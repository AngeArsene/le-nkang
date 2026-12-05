CREATE TABLE "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE "users"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "email" varchar not null,
  "email_verified_at" datetime,
  "password" varchar not null,
  "remember_token" varchar,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE TABLE "password_reset_tokens"(
  "email" varchar not null,
  "token" varchar not null,
  "created_at" datetime,
  primary key("email")
);
CREATE TABLE "sessions"(
  "id" varchar not null,
  "user_id" integer,
  "ip_address" varchar,
  "user_agent" text,
  "payload" text not null,
  "last_activity" integer not null,
  primary key("id")
);
CREATE INDEX "sessions_user_id_index" on "sessions"("user_id");
CREATE INDEX "sessions_last_activity_index" on "sessions"("last_activity");
CREATE TABLE "cache"(
  "key" varchar not null,
  "value" text not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE INDEX "cache_expiration_index" on "cache"("expiration");
CREATE TABLE "cache_locks"(
  "key" varchar not null,
  "owner" varchar not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE INDEX "cache_locks_expiration_index" on "cache_locks"("expiration");
CREATE TABLE "jobs"(
  "id" integer primary key autoincrement not null,
  "queue" varchar not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
CREATE INDEX "jobs_queue_index" on "jobs"("queue");
CREATE TABLE "job_batches"(
  "id" varchar not null,
  "name" varchar not null,
  "total_jobs" integer not null,
  "pending_jobs" integer not null,
  "failed_jobs" integer not null,
  "failed_job_ids" text not null,
  "options" text,
  "cancelled_at" integer,
  "created_at" integer not null,
  "finished_at" integer,
  primary key("id")
);
CREATE TABLE "failed_jobs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "connection" varchar not null,
  "queue" varchar not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE INDEX "failed_jobs_connection_queue_failed_at_index" on "failed_jobs"(
  "connection",
  "queue",
  "failed_at"
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE "announcements"(
  "id" integer primary key autoincrement not null,
  "slug" varchar not null,
  "title" varchar not null,
  "description" text not null,
  "created_at" datetime,
  "updated_at" datetime,
  "views_count" integer not null default '0'
);
CREATE UNIQUE INDEX "announcements_slug_unique" on "announcements"("slug");
CREATE TABLE "favorites"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "announcement_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("announcement_id") references "announcements"("id") on delete cascade
);
CREATE UNIQUE INDEX "favorites_user_id_announcement_id_unique" on "favorites"(
  "user_id",
  "announcement_id"
);
CREATE TABLE "reviews"(
  "id" integer primary key autoincrement not null,
  "announcement_id" integer not null,
  "first_name" varchar not null,
  "note" integer not null,
  "opinion" varchar not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE TABLE "announcement_views"(
  "id" integer primary key autoincrement not null,
  "announcement_id" integer not null,
  "user_id" integer,
  "visitor_id" varchar not null,
  "viewed_on" date not null,
  foreign key("announcement_id") references "announcements"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "announcement_views_announcement_id_visitor_id_unique" on "announcement_views"(
  "announcement_id",
  "visitor_id"
);
CREATE INDEX "announcement_views_announcement_id_viewed_on_index" on "announcement_views"(
  "announcement_id",
  "viewed_on"
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2026_10_25_154303_create_announcements_table',1);
INSERT INTO migrations VALUES(5,'2026_11_06_091605_add_views_count_to_announcements_table',1);
INSERT INTO migrations VALUES(6,'2026_11_08_162439_create_favorites_table',1);
INSERT INTO migrations VALUES(7,'2026_11_15_162930_create_reviews_table',1);
INSERT INTO migrations VALUES(8,'2026_11_20_102056_create_announcement_views_table',1);
