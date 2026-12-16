CREATE TABLE IF NOT EXISTS search_jobs (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 query text NOT NULL CHECK (length(query) BETWEEN 1 AND 500), mode text NOT NULL CHECK (mode IN ('keyword','semantic','visual')),
 status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','PROCESSING','COMPLETED','FAILED')),
 results jsonb, created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS search_jobs_queue_idx ON search_jobs(status,created_at);
CREATE INDEX IF NOT EXISTS search_jobs_owner_idx ON search_jobs(user_id,created_at);