-- Casa de vânzări: schema bazei de date Supabase (varianta fără login).
-- Se rulează: Supabase → SQL Editor → New query → lipești tot fișierul → Run.
-- Poate fi rulat din nou oricând: păstrează produsele și vânzările.
--
-- Cine ce poate face (aplicația folosește doar cheia publică „anon”):
--   oricine are aplicația:   vede nomenclatorul, trimite vânzări, își elimină propriile bonuri (după id-ul secret al vânzării)
--   cu codul de administrator: încarcă nomenclatorul, descarcă vânzările tuturor caselor, elimină orice bon
-- Codul de administrator se setează o dată, separat (vezi SUPABASE.md):
--   select public.set_admin_code('codul-tau');

-- ============ TABELE ============

create table if not exists public.products (
  code        text primary key,                       -- cod de bare
  sku         text not null default '',               -- articol
  name        text not null,                          -- denumire
  price       numeric(12,2) not null default 0,       -- preț
  disc        numeric(5,2)  not null default 0 check (disc between 0 and 100), -- reducere %
  updated_at  timestamptz   not null default now()
);

create table if not exists public.sales (
  id           bigint generated always as identity primary key,  -- nr. bon
  created_at   timestamptz not null default now(),
  seller_name  text,                     -- numele casei / dispozitivului
  pay          text not null,            -- numerar / card / mixt
  cash         numeric(12,2),            -- la plata mixtă: partea în numerar (restul pe card)
  gross        numeric(12,2) not null,   -- sumă fără reducere
  discount     numeric(12,2) not null,   -- reducere
  total        numeric(12,2) not null,   -- sumă cu reducere
  items        jsonb not null            -- produsele din bon
);
-- Pentru bazele create cu varianta din noiembrie (cu login):
alter table public.sales add column if not exists seller_name text;
alter table public.sales add column if not exists cash       numeric(12,2);
alter table public.sales add column if not exists client_id  uuid;          -- id secret dat de dispozitiv: aceeași vânzare trimisă de 2 ori se salvează o dată
alter table public.sales add column if not exists deleted_at timestamptz;   -- bon eliminat (rămâne în bază, iese din rapoarte)
alter table public.sales add column if not exists deleted_by text;
do $$ begin
  if exists (select 1 from information_schema.columns where table_schema='public' and table_name='sales' and column_name='seller_id') then
    alter table public.sales alter column seller_id drop not null;
    alter table public.sales alter column seller_id drop default;
  end if;
end $$;
alter table public.sales drop constraint if exists sales_pay_check;
alter table public.sales add constraint sales_pay_check check (pay in ('numerar','card','mixt'));
alter table public.sales drop constraint if exists sales_cash_check;
alter table public.sales add constraint sales_cash_check check (pay <> 'mixt' or (cash > 0 and cash < total));
create index if not exists sales_created_at_idx on public.sales (created_at);
create unique index if not exists sales_client_id_idx on public.sales (client_id);

-- Codul de administrator (se păstrează doar amprenta lui, nu codul).
create table if not exists public.admin_code (
  id    boolean primary key default true check (id),
  hash  text not null
);

-- Curățenie după varianta cu login (dacă a fost rulată).
drop trigger if exists sales_bi on public.sales;
drop function if exists public.sales_before_insert();
drop function if exists public.load_products(jsonb, boolean);
drop function if exists public.delete_sale(bigint);

-- ============ FUNCȚII ============

create or replace function public.set_admin_code(code text) returns text
language plpgsql security definer set search_path = public as $$
begin
  if length(coalesce(code, '')) < 6 then raise exception 'Codul trebuie să aibă cel puțin 6 caractere'; end if;
  insert into public.admin_code (id, hash) values (true, encode(sha256(convert_to(code, 'UTF8')), 'hex'))
  on conflict (id) do update set hash = excluded.hash;
  return 'Codul de administrator a fost setat';
end $$;

create or replace function public.check_admin(code text) returns boolean
language sql stable security definer set search_path = public as $$
  select exists (select 1 from public.admin_code where hash = encode(sha256(convert_to(coalesce(code, ''), 'UTF8')), 'hex'));
$$;

create or replace function public.require_admin(code text) returns void
language plpgsql stable security definer set search_path = public as $$
begin
  if not public.check_admin(code) then raise exception 'Cod de administrator greșit'; end if;
end $$;

-- Trimiterea unei vânzări de pe o casă. Aceeași vânzare (același client_id) se salvează o singură dată.
-- Ora: cea a vânzării (și dacă a fost făcută fără internet, până la 31 de zile în urmă), altfel ora serverului.
create or replace function public.add_sale(sale jsonb) returns bigint
language plpgsql security definer set search_path = public as $$
declare cid uuid := (sale->>'client_id')::uuid; t timestamptz := (sale->>'date')::timestamptz; p text := sale->>'pay'; new_id bigint;
begin
  if cid is null then raise exception 'Lipsește client_id'; end if;
  select id into new_id from public.sales where client_id = cid;
  if new_id is not null then return new_id; end if;
  if t is null or t > now() + interval '5 minutes' or t < now() - interval '31 days' then t := now(); end if;
  insert into public.sales (client_id, created_at, seller_name, pay, cash, gross, discount, total, items)
  values (cid, t, left(coalesce(sale->>'seller', ''), 60), p,
          case when p = 'mixt' then (sale->>'cash')::numeric end,
          (sale->>'gross')::numeric, (sale->>'discount')::numeric, (sale->>'total')::numeric,
          coalesce(sale->'items', '[]'::jsonb))
  returning id into new_id;
  return new_id;
end $$;

-- Casa își elimină un bon greșit (știe client_id-ul lui). Bonul rămâne în bază, marcat „eliminat”.
create or replace function public.delete_own_sale(cid uuid, who text) returns boolean
language plpgsql security definer set search_path = public as $$
begin
  update public.sales set deleted_at = now(), deleted_by = left(coalesce(who, ''), 60)
   where client_id = cid and deleted_at is null;
  return found;
end $$;

-- ===== doar cu codul de administrator =====

create or replace function public.admin_load_products(admin text, items jsonb, replace boolean default true) returns integer
language plpgsql security definer set search_path = public as $$
declare n integer;
begin
  perform public.require_admin(admin);
  if replace then delete from public.products where true; end if;
  insert into public.products (code, sku, name, price, disc, updated_at)
  select x->>'code', coalesce(x->>'sku', ''), x->>'name',
         coalesce((x->>'price')::numeric, 0), coalesce((x->>'disc')::numeric, 0), now()
  from jsonb_array_elements(items) as x
  where coalesce(x->>'code', '') <> '' and coalesce(x->>'name', '') <> ''
  on conflict (code) do update
    set sku = excluded.sku, name = excluded.name, price = excluded.price, disc = excluded.disc, updated_at = now();
  get diagnostics n = row_count;
  return n;
end $$;

create or replace function public.admin_delete_product(admin text, p_code text) returns boolean
language plpgsql security definer set search_path = public as $$
begin
  perform public.require_admin(admin);
  delete from public.products where code = p_code;
  return found;
end $$;

-- Vânzările tuturor caselor de la o dată încolo (cele mai noi 20 000).
create or replace function public.admin_sales(admin text, since timestamptz)
returns setof public.sales
language plpgsql stable security definer set search_path = public as $$
begin
  perform public.require_admin(admin);
  return query select * from public.sales where created_at >= since order by id desc limit 20000;
end $$;

create or replace function public.admin_delete_sale(admin text, p_id bigint, who text) returns boolean
language plpgsql security definer set search_path = public as $$
begin
  perform public.require_admin(admin);
  update public.sales set deleted_at = now(), deleted_by = left(coalesce(who, ''), 60)
   where id = p_id and deleted_at is null;
  return found;
end $$;

-- ============ REGULI DE ACCES ============
-- Tabelele nu se pot modifica direct prin API; doar prin funcțiile de mai sus.

alter table public.products   enable row level security;
alter table public.sales      enable row level security;
alter table public.admin_code enable row level security;

do $$ declare r record; begin
  for r in select policyname, tablename from pg_policies where schemaname = 'public' and tablename in ('products','sales') loop
    execute format('drop policy %I on public.%I', r.policyname, r.tablename);
  end loop;
end $$;
create policy "produse: citire" on public.products for select to anon, authenticated using (true);

revoke all on public.products, public.sales, public.admin_code from anon, authenticated;
grant usage on schema public to anon, authenticated;
grant select on public.products to anon, authenticated;

revoke execute on function public.set_admin_code(text), public.check_admin(text), public.require_admin(text) from public, anon, authenticated;
revoke execute on function public.add_sale(jsonb), public.delete_own_sale(uuid, text),
  public.admin_load_products(text, jsonb, boolean), public.admin_delete_product(text, text),
  public.admin_sales(text, timestamptz), public.admin_delete_sale(text, bigint, text) from public;
grant execute on function public.add_sale(jsonb), public.delete_own_sale(uuid, text),
  public.admin_load_products(text, jsonb, boolean), public.admin_delete_product(text, text),
  public.admin_sales(text, timestamptz), public.admin_delete_sale(text, bigint, text) to anon, authenticated;
