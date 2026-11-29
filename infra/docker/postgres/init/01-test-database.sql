-- Runs once, when the PostgreSQL volume is initialised: creates the dedicated test database.
-- Existing volumes: run `scripts/dev.sh setup` (01-T9) or create it manually once.
CREATE DATABASE lumret_test;
