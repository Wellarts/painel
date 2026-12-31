create role postgres login createrole createdb bypassrls; create role anon; create role authenticated; create role service_role bypassrls;
grant anon, authenticated, service_role to postgres with admin option;
create database sysmec owner postgres;
\c sysmec
alter schema public owner to postgres; grant usage on schema public to anon, authenticated, service_role;
create schema extensions; create extension pgcrypto schema extensions; grant usage on schema extensions to public;
create schema auth authorization postgres; create schema storage authorization postgres; grant usage on schema auth, storage to authenticated;
set role postgres;
create table auth.users(id uuid primary key default gen_random_uuid(), email text, encrypted_password text, last_sign_in_at timestamptz, updated_at timestamptz);
create table auth.sessions(id uuid default gen_random_uuid(), user_id uuid);
create function auth.uid() returns uuid language sql stable as $$ select nullif(current_setting('request.jwt.claim.sub',true),'')::uuid $$;
create table storage.buckets(id text primary key,name text,public boolean,file_size_limit bigint,allowed_mime_types text[]);
create table storage.objects(id uuid default gen_random_uuid(),bucket_id text,name text); alter table storage.objects enable row level security;
