-- 02-T8 benchmark spike — synthetic data. Volume = full target × :scale (full: 50 M responses, 100 M answers,
-- 50 M invitations, 200 tenants). Tenant sizes are skewed (tenant 1 ≈ 17 % of all rows) so the largest tenant
-- approximates the "10 M responses / 12 months" dashboard target at full scale. Loaded as the owner (superuser,
-- bypasses RLS); measured as lumret_app (bench.sql).
\set ON_ERROR_STOP on
set synchronous_commit = off;
select setseed(0.42);

select (50000000 * :scale)::bigint as n_invitations, (50000000 * :scale)::bigint as n_responses \gset

insert into tenants select g, 'bench-' || g from generate_series(1, 200) g;
insert into divisions select t, d, 'Division ' || d from generate_series(1, 200) t, generate_series(1, 50) d;
insert into touchpoints select t, p, 'Touchpoint ' || p from generate_series(1, 200) t, generate_series(1, 10) p;

-- Skewed tenant for row g: 1 + floor(200 · u³).
insert into respondents
select tenant_id, g, decode(md5(g::text), 'hex')
  from (select g, 1 + floor(200 * random() ^ 3)::bigint as tenant_id
          from generate_series(1, :n_invitations / 2) g) s;

insert into invitations
select tenant_id, g, created_at, 1 + floor(random() * (:n_invitations / 2))::bigint,
       1 + floor(random() * 10)::bigint, 1 + floor(random() * 50)::bigint,
       case when r < 0.02 then 'pending' when r < 0.97 then 'sent' when r < 0.99 then 'rejected' else 'failed' end,
       created_at + interval '5 minutes', case when r >= 0.02 and r < 0.97 then created_at + interval '6 minutes' end
  from (select g, 1 + floor(200 * random() ^ 3)::bigint as tenant_id, random() as r,
               (now() - random() * interval '365 days') as created_at
          from generate_series(1, :n_invitations) g) s;
-- A slice of pending invitations is due now (for the claim query).
update invitations set scheduled_at = now() - random() * interval '1 hour' where status = 'pending' and random() < 0.1;

insert into responses
select tenant_id, g, started_at, case when random() < 0.8 then g end,
       1 + floor(random() * 10)::bigint, 1 + floor(random() * 50)::bigint,
       case when random() < 0.85 then started_at + interval '3 minutes' end,
       (array['cs', 'sk', 'de', 'hu', 'pl', 'en'])[1 + floor(random() * 6)::int]
  from (select g, 1 + floor(200 * random() ^ 3)::bigint as tenant_id,
               (now() - random() * interval '365 days') as started_at
          from generate_series(1, :n_responses) g) s;

-- Two answers per response: question 1 = NPS 0–10, question 2 = comment (30 % filled).
insert into answers
select tenant_id, id, started_at, 1, floor(random() * 11)::smallint, null from responses;
insert into answers
select tenant_id, id, started_at, 2, null,
       case when random() < 0.3 then 'Synthetic comment ' || id end from responses;

-- Daily NPS roll-up (Phase 11 keeps it incremental; built in one pass here).
insert into metric_rollups_daily
select r.tenant_id, (r.started_at at time zone 'utc')::date, r.touchpoint_id, r.division_id, 'nps', count(*),
       count(*) filter (where a.value >= 9), count(*) filter (where a.value between 7 and 8),
       count(*) filter (where a.value <= 6)
  from responses r join answers a on a.tenant_id = r.tenant_id and a.response_id = r.id
                                 and a.started_at = r.started_at and a.question_id = 1
 group by 1, 2, 3, 4;

vacuum analyze;

select 'tenants' as table, count(*) from tenants
union all select 'respondents', count(*) from respondents
union all select 'invitations', count(*) from invitations
union all select 'responses', count(*) from responses
union all select 'answers', count(*) from answers
union all select 'metric_rollups_daily', count(*) from metric_rollups_daily
union all select 'largest tenant responses', max(c) from (select count(*) c from responses group by tenant_id) x;
select pg_size_pretty(pg_database_size(current_database())) as database_size;
