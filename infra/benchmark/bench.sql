-- 02-T8 benchmark spike — measurements as the application role (row-level security active), warm cache.
-- Each query runs :iterations times; $1 = tenant id ('largest' = tenant 1, 'weighted' = skewed random tenant),
-- $2 = random respondent id. Reports p50 / p95 / max in milliseconds, then EXPLAIN ANALYZE for the largest tenant.
\set ON_ERROR_STOP on

create or replace function bench(p_label text, p_sql text, p_tenants text, p_iterations integer)
returns table (query text, tenants text, runs integer, p50_ms numeric, p95_ms numeric, max_ms numeric)
language plpgsql as $$
declare
    v_times double precision[] := '{}';
    v_tenant bigint;
    v_respondents bigint := respondent_count();
    v_start timestamptz;
begin
    for i in 1 .. p_iterations loop
        v_tenant := case when p_tenants = 'largest' then 1 else 1 + floor(200 * random() ^ 3)::bigint end;
        perform set_config('app.tenant_id', v_tenant::text, true);
        v_start := clock_timestamp();
        execute p_sql using v_tenant, 1 + floor(random() * greatest(v_respondents, 1))::bigint;
        v_times := v_times || extract(epoch from clock_timestamp() - v_start) * 1000;
    end loop;
    return query
        select p_label, p_tenants, p_iterations,
               round(percentile_cont(0.50) within group (order by t)::numeric, 1),
               round(percentile_cont(0.95) within group (order by t)::numeric, 1),
               round(max(t)::numeric, 1)
          from unnest(v_times) as t;
end $$;

-- respondents is counted inside bench() before RLS context exists; let the app role count all ids for sampling.
create or replace function respondent_count() returns bigint language sql security definer as 'select count(*) from respondents';

set role lumret_app;

\echo '=== Latency (ms), warm cache, as lumret_app with RLS ==='
select * from bench('Q1 responses list, first page (keyset, 50 rows)',
  'select id, started_at, touchpoint_id, division_id, completed_at from responses
    where tenant_id = $1 order by started_at desc, id desc limit 50', 'weighted', :iterations)
union all
select * from bench('Q1 responses list, first page (keyset, 50 rows)',
  'select id, started_at, touchpoint_id, division_id, completed_at from responses
    where tenant_id = $1 order by started_at desc, id desc limit 50', 'largest', :iterations)
union all
select * from bench('Q2 responses list, page 6 months back (keyset)',
  'select id, started_at from responses
    where tenant_id = $1 and (started_at, id) < (now() - interval ''180 days'', 0)
    order by started_at desc, id desc limit 50', 'largest', :iterations)
union all
select * from bench('Q3 NPS by month, 12 months, from raw answers',
  'select date_trunc(''month'', started_at), count(*),
          100.0 * (count(*) filter (where value >= 9) - count(*) filter (where value <= 6)) / nullif(count(*), 0)
     from answers where tenant_id = $1 and question_id = 1 and started_at >= now() - interval ''12 months''
    group by 1 order by 1', 'largest', :iterations)
union all
select * from bench('Q4 NPS by month, 12 months, from daily roll-up',
  'select date_trunc(''month'', day), sum(n), 100.0 * (sum(promoters) - sum(detractors)) / nullif(sum(n), 0)
     from metric_rollups_daily where tenant_id = $1 and metric = ''nps'' and day >= current_date - 365
    group by 1 order by 1', 'largest', :iterations)
union all
select * from bench('Q5 NPS by division, 12 months, from daily roll-up',
  'select division_id, sum(n), 100.0 * (sum(promoters) - sum(detractors)) / nullif(sum(n), 0)
     from metric_rollups_daily where tenant_id = $1 and metric = ''nps'' and day >= current_date - 365
    group by 1 order by 3 desc', 'largest', :iterations)
union all
select * from bench('Q6 frequency check (last send to respondent+touchpoint)',
  'select max(sent_at) from invitations
    where tenant_id = $1 and respondent_id = $2 and touchpoint_id = 3 and sent_at >= now() - interval ''90 days''',
  'weighted', :iterations)
union all
select * from bench('Q7 claim 100 due invitations (for update skip locked)',
  'with c as (select tenant_id, id, created_at from invitations
               where tenant_id = $1 and status = ''pending'' and scheduled_at <= now()
               order by scheduled_at limit 100 for update skip locked)
   select count(*) from c', 'largest', :iterations)
union all
select * from bench('Q8 comment substring search, 30 days (no trigram index)',
  'select count(*) from answers
    where tenant_id = $1 and question_id = 2 and started_at >= now() - interval ''30 days''
      and comment ilike ''%comment 12%''', 'largest', :iterations);

\echo '=== Plans for the largest tenant ==='
select set_config('app.tenant_id', '1', false);
explain (analyze, buffers, costs off, timing off, summary on)
select id, started_at from responses where tenant_id = 1 order by started_at desc, id desc limit 50;
explain (analyze, buffers, costs off, timing off, summary on)
select date_trunc('month', started_at), count(*) from answers
 where tenant_id = 1 and question_id = 1 and started_at >= now() - interval '12 months' group by 1;
explain (analyze, buffers, costs off, timing off, summary on)
select date_trunc('month', day), sum(n) from metric_rollups_daily
 where tenant_id = 1 and metric = 'nps' and day >= current_date - 365 group by 1;
explain (analyze, buffers, costs off, timing off, summary on)
select max(sent_at) from invitations
 where tenant_id = 1 and respondent_id = 12345 and touchpoint_id = 3 and sent_at >= now() - interval '90 days';
reset role;
