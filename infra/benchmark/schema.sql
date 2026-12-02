-- 02-T8 benchmark spike — provisional schema (docs/DATA_MODEL.md §6 shapes; NOT the real module tables, which
-- arrive in Phases 08–11). Runs only in the dedicated database lumret_bench (scripts/benchmark-spike.sh).
-- Keys led by tenant_id, monthly partitions over 12 months, forced row-level security as in production.
\set ON_ERROR_STOP on

create table tenants (id bigint primary key, slug text not null);

create table divisions (tenant_id bigint not null references tenants (id), id bigint not null, name text not null,
                        primary key (tenant_id, id));
create table touchpoints (tenant_id bigint not null references tenants (id), id bigint not null, name text not null,
                          primary key (tenant_id, id));
create table respondents (tenant_id bigint not null references tenants (id), id bigint not null,
                          email_bidx bytea not null, primary key (tenant_id, id));
create unique index respondents_email_bidx on respondents (tenant_id, email_bidx);

create table invitations (
    tenant_id bigint not null, id bigint not null, created_at timestamptz not null,
    respondent_id bigint not null, touchpoint_id bigint not null, division_id bigint not null,
    status text not null check (status in ('pending', 'sent', 'rejected', 'failed')),
    scheduled_at timestamptz not null, sent_at timestamptz,
    primary key (tenant_id, id, created_at)
) partition by range (created_at);
create index invitations_frequency on invitations (tenant_id, respondent_id, touchpoint_id, sent_at desc);
create index invitations_due on invitations (scheduled_at) where status = 'pending';

create table responses (
    tenant_id bigint not null, id bigint not null, started_at timestamptz not null,
    invitation_id bigint, touchpoint_id bigint not null, division_id bigint not null,
    completed_at timestamptz, language text not null,
    primary key (tenant_id, id, started_at)
) partition by range (started_at);
create index responses_list on responses (tenant_id, started_at desc, id desc);
create index responses_division on responses (tenant_id, division_id, started_at);

create table answers (
    tenant_id bigint not null, response_id bigint not null, started_at timestamptz not null,
    question_id integer not null, value smallint, comment text,
    primary key (tenant_id, response_id, question_id, started_at)
) partition by range (started_at);
create index answers_question on answers (tenant_id, question_id, started_at);

create table metric_rollups_daily (
    tenant_id bigint not null, day date not null, touchpoint_id bigint not null, division_id bigint not null,
    metric text not null, n integer not null, promoters integer not null, passives integer not null,
    detractors integer not null,
    primary key (tenant_id, metric, day, touchpoint_id, division_id)
);

-- Monthly partitions: 12 months back to 1 month ahead (UTC), plus defaults.
do $$
declare m date; t text;
begin
    foreach t in array array['invitations', 'responses', 'answers'] loop
        for i in -12 .. 1 loop
            m := (date_trunc('month', now() at time zone 'utc') + make_interval(months => i))::date;
            execute format('create table %I partition of %I for values from (%L) to (%L)',
                           t || '_y' || to_char(m, 'YYYY"m"MM'), t, m::timestamptz, (m + interval '1 month')::timestamptz);
        end loop;
        execute format('create table %I partition of %I default', t || '_default', t);
    end loop;
end $$;

-- Row-level security exactly as docs/DATA_MODEL.md §3.
do $$
declare t text;
begin
    foreach t in array array['divisions', 'touchpoints', 'respondents', 'invitations', 'responses', 'answers', 'metric_rollups_daily'] loop
        execute format('alter table %I enable row level security', t);
        execute format('alter table %I force row level security', t);
        execute format($p$create policy tenant_isolation on %I
                         using (tenant_id = nullif(current_setting('app.tenant_id', true), '')::bigint)
                         with check (tenant_id = nullif(current_setting('app.tenant_id', true), '')::bigint)$p$, t);
    end loop;
end $$;

grant usage on schema public to lumret_app;
grant select, insert, update, delete on all tables in schema public to lumret_app;
