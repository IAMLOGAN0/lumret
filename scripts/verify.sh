#!/usr/bin/env bash
# LUMRET repository verification. Exit code 0 = all checks passed.
# Usage: bash scripts/verify.sh
set -u
cd "$(dirname "$0")/.." || exit 2

fail=0; warn=0
ok()   { printf '  [PASS] %s\n' "$1"; }
bad()  { printf '  [FAIL] %s\n' "$1"; fail=$((fail+1)); }
note() { printf '  [WARN] %s\n' "$1"; warn=$((warn+1)); }
skip() { printf '  [SKIP] %s\n' "$1"; }

echo "1. Required documents"
required="CLAUDE.md README.md .gitignore .env.example docs/PROJECT_OVERVIEW.md docs/ARCHITECTURE.md docs/DEVELOPMENT_RULES.md
docs/MASTER_ROADMAP.md docs/PHASE_CHECKLIST.md docs/FEATURE_CHECKLIST.md docs/DEPENDENCIES.md docs/CURRENT_STATUS.md
docs/DEVELOPER_HANDOVER.md docs/EXECUTION_LOG.md docs/DECISIONS_LOG.md docs/BLOCKERS.md docs/TESTING_STRATEGY.md
docs/QUALITY_CHECKLIST.md docs/DATA_MODEL.md docs/requirements/BUSINESS_RULES.md docs/requirements/INTEGRATIONS.md infra/docker/compose.yml"
missing=0
for f in $required; do
  if [ ! -s "$f" ]; then bad "missing or empty: $f"; missing=1; fi
done
[ $missing -eq 0 ] && ok "all $(echo $required | wc -w) required files present and non-empty"

echo "2. Phase specifications"
phase_files=$(ls docs/phases/PHASE-*.md 2>/dev/null)
count=$(echo "$phase_files" | grep -c . || true)
[ "$count" -ge 22 ] && ok "$count phase files" || bad "expected ≥ 22 phase files, found $count"
for f in $phase_files; do
  for s in "## 1. Objective" "## 2. Scope" "## 3. Dependencies" "## 4. Features" "## 5. Tasks" "## 6. Expected deliverables" \
           "## 7. Acceptance criteria" "## 8. Testing requirements" "## 9. Security requirements" "## 10. Completion criteria"; do
    grep -qF "$s" "$f" || bad "$f lacks section '$s'"
  done
  badmarks=$(grep -nE '^\s*- \[[^ x~!]\]' "$f" || true)
  [ -n "$badmarks" ] && bad "$f has invalid task markers: $badmarks"
  grep -qE '^- \[[ x~!]\] [0-9P]+-' "$f" || bad "$f has no task checklist"
done
[ $fail -eq 0 ] && ok "every phase file has all 10 sections and valid task markers"

echo "3. Phase checklist"
for f in $phase_files; do
  b=$(basename "$f")
  [ "$b" = "PHASE-00.md" ] && continue
  grep -qF "phases/$b" docs/PHASE_CHECKLIST.md || bad "PHASE_CHECKLIST does not link $b"
done
inprog=$(grep -cE '^\| \[~\] \|' docs/PHASE_CHECKLIST.md || true)
[ "$inprog" -le 1 ] && ok "at most one phase in progress ($inprog)" || bad "$inprog phases in progress (max 1)"

echo "4. Feature checklist"
ids=$(grep -oE '^\| \[[ x~!]\] \| F-[0-9]{3} ' docs/FEATURE_CHECKLIST.md | grep -oE 'F-[0-9]{3}')
n=$(echo "$ids" | grep -c . || true)
u=$(echo "$ids" | sort -u | grep -c . || true)
[ "$n" -eq 220 ] && ok "220 feature rows" || bad "expected 220 feature rows, found $n"
[ "$n" -eq "$u" ] && ok "feature IDs unique" || bad "duplicate feature IDs ($n rows, $u unique)"
badf=$(grep -nE '^\| \[[^ x~!]\] \| F-' docs/FEATURE_CHECKLIST.md || true)
[ -z "$badf" ] && ok "feature status markers valid" || bad "invalid feature status markers: $badf"

echo "5. Secrets and environment files"
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  tracked=$(git ls-files)
  echo "$tracked" | grep -qE '(^|/)\.env$|(^|/)\.env\.(local|production|staging)$' && bad ".env file is tracked" || ok "no .env tracked"
  secrets=$(git grep -nIE -e '-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----' -e 'AKIA[0-9A-Z]{16}' -e 'sk-[A-Za-z0-9]{20,}' -e 'xox[baprs]-[A-Za-z0-9-]{10,}' -- ':!scripts/verify.sh' 2>/dev/null || true)
  [ -z "$secrets" ] && ok "no secret patterns in tracked files" || bad "possible secrets: $secrets"
  filled=$(git grep -nIE '^[A-Z0-9_]*(PASSWORD|SECRET|TOKEN|KEY)[A-Z0-9_]*=.+' -- .env.example '*/.env.example' 2>/dev/null || true)
  [ -z "$filled" ] && ok "no .env.example contains secret values" || bad ".env.example contains values: $filled"
else
  note "not a git repository — secret checks on tracked files skipped"
fi

echo "6. Independence scan"
if [ -f .forbidden-terms.local ]; then
  terms=$(grep -vE '^\s*(#|$)' .forbidden-terms.local)
  hits=0
  while IFS= read -r t; do
    [ -z "$t" ] && continue
    esc=$(printf '%s' "$t" | sed 's/[][\.*^$+?(){}|/]/\\&/g')
    grep -rIiqE --exclude-dir=.git --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=dist --exclude=.forbidden-terms.local -- "(^|[^[:alnum:]_])${esc}([^[:alnum:]_]|$)" .
    rc=$?
    if [ $rc -eq 0 ]; then bad "forbidden term found: '$t'"; hits=1
    elif [ $rc -ne 1 ]; then bad "scan error (grep exit $rc) for term '$t' — scan result not trustworthy"; hits=1
    fi
  done <<< "$terms"
  [ $hits -eq 0 ] && ok "no forbidden terms ($(echo "$terms" | grep -c .) checked)"
else
  note "no .forbidden-terms.local (untracked list of other systems' names/hosts) — independence scan skipped"
fi

echo "7. Infrastructure configuration"
if command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
  if LUMRET_DB_PASSWORD=verify LUMRET_DB_APP_PASSWORD=verify LUMRET_DB_PLATFORM_PASSWORD=verify LUMRET_S3_ROOT_PASSWORD=verify docker compose -f infra/docker/compose.yml --profile app config --quiet 2>/tmp/lumret-compose.err; then
    ok "compose file valid (infrastructure + app profile)"
  else
    bad "compose file invalid: $(head -3 /tmp/lumret-compose.err)"
  fi
else
  skip "docker compose not available — compose validation not executed"
fi

echo "8. Application structure (Phase 01+)"
structure="backend/artisan backend/composer.json backend/composer.lock backend/phpstan.neon backend/pint.json backend/phpunit.xml
backend/app/Kernel/KernelServiceProvider.php backend/tests/Arch/ArchTest.php frontend/package.json frontend/package-lock.json
frontend/src/api/generated/schema.ts runtime/package.json runtime/package-lock.json api/openapi/lumret-v1.yaml api/redocly.yaml
api/package-lock.json .github/workflows/ci.yml infra/docker/php/Dockerfile infra/docker/nginx/Dockerfile .dockerignore
scripts/dev.sh scripts/php.sh backend/storage/framework/cache/.gitignore backend/storage/framework/cache/data/.gitignore
backend/storage/framework/sessions/.gitignore backend/storage/framework/testing/.gitignore backend/storage/framework/views/.gitignore"
smissing=0
for f in $structure; do
  [ -s "$f" ] || { bad "missing or empty: $f"; smissing=1; }
done
[ $smissing -eq 0 ] && ok "all $(echo $structure | wc -w) application structure files present"
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  generated=$(git ls-files | grep -E '(^|/)(node_modules|vendor)/|^frontend/dist/|^backend/public/runtime/|^backend/storage/(logs|framework)/|\.phpunit\.result\.cache$' | grep -vE '\.gitignore$|\.gitkeep$' || true)
  [ -z "$generated" ] && ok "no dependency folders or build output tracked" || bad "generated files tracked: $(echo "$generated" | head -5)"
fi

echo "9. Git state (informational)"
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  printf '  branch: %s\n' "$(git branch --show-current)"
  printf '  latest commit: %s\n' "$(git log -1 --format='%h %s' 2>/dev/null || echo 'none')"
  dirty=$(git status --porcelain | wc -l | tr -d ' ')
  printf '  uncommitted entries: %s\n' "$dirty"
fi

echo
if [ $fail -eq 0 ]; then echo "RESULT: PASS ($warn warning(s))"; exit 0; else echo "RESULT: FAIL ($fail failure(s), $warn warning(s))"; exit 1; fi
