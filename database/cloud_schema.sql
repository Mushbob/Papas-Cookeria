
CREATE EXTENSION IF NOT EXISTS vector;

-- User accounts and role-based access control
CREATE TABLE IF NOT EXISTS users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member'
        CHECK (role IN ('member', 'admin')),
    email_verified BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    xp INTEGER NOT NULL DEFAULT 0 CHECK (xp >= 0),
    chef_coins INTEGER NOT NULL DEFAULT 0
        CHECK (chef_coins >= 0),
    created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

-- Multimodal asset management
CREATE TABLE IF NOT EXISTS assets (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id),
    filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    storage_uri TEXT UNIQUE NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'PENDING'
        CHECK (status IN (
            'PENDING',
            'PROCESSING',
            'COMPLETED',
            'FAILED'
        )),
    summary TEXT,
    extracted_metadata JSONB,
    text_embedding vector(768),
    multimodal_embedding vector(1408),
    error_message TEXT,
    retry_count INTEGER DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP
);

-- Semantic search indexes
CREATE INDEX IF NOT EXISTS assets_text_embedding_idx
ON assets USING hnsw
(text_embedding vector_cosine_ops);

CREATE INDEX IF NOT EXISTS assets_multimodal_embedding_idx
ON assets USING hnsw
(multimodal_embedding vector_cosine_ops);

-- Asset ownership and processing indexes
CREATE INDEX IF NOT EXISTS assets_user_id_idx
ON assets(user_id);

CREATE INDEX IF NOT EXISTS assets_status_idx
ON assets(status);

CREATE TABLE IF NOT EXISTS search_jobs (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 query text NOT NULL CHECK (length(query) BETWEEN 1 AND 500), mode text NOT NULL CHECK (mode IN ('keyword','semantic','visual')),
 status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','PROCESSING','COMPLETED','FAILED')),
 results jsonb, created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS search_jobs_queue_idx ON search_jobs(status,created_at);
CREATE INDEX IF NOT EXISTS search_jobs_owner_idx ON search_jobs(user_id,created_at);
CREATE TABLE IF NOT EXISTS kitchen_recipes(id uuid PRIMARY KEY DEFAULT gen_random_uuid(),user_id uuid NOT NULL REFERENCES users(id),title varchar(150) NOT NULL,ingredients text NOT NULL,instructions text NOT NULL,calories integer CHECK(calories>=0),created_at timestamptz DEFAULT now());
CREATE TABLE IF NOT EXISTS kitchen_pantry(id uuid PRIMARY KEY DEFAULT gen_random_uuid(),user_id uuid NOT NULL REFERENCES users(id),ingredient varchar(150) NOT NULL,quantity varchar(100) NOT NULL,created_at timestamptz DEFAULT now());
CREATE INDEX IF NOT EXISTS kitchen_recipes_owner ON kitchen_recipes(user_id);
CREATE INDEX IF NOT EXISTS kitchen_pantry_owner ON kitchen_pantry(user_id);

ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_secret text;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_enabled boolean NOT NULL DEFAULT false;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_last_step bigint NOT NULL DEFAULT -1;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_attempts integer NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_locked_until timestamptz;
CREATE TABLE IF NOT EXISTS search_jobs (
 id uuid PRIMARY KEY DEFAULT gen_random_uuid(), user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 query text NOT NULL CHECK (length(query) BETWEEN 1 AND 500), mode text NOT NULL CHECK (mode IN ('keyword','semantic','visual')),
 status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','PROCESSING','COMPLETED','FAILED')),
 results jsonb, created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS search_jobs_queue_idx ON search_jobs(status,created_at);
CREATE INDEX IF NOT EXISTS search_jobs_owner_idx ON search_jobs(user_id,created_at);
CREATE TABLE IF NOT EXISTS kitchen_recipes(id uuid PRIMARY KEY DEFAULT gen_random_uuid(),user_id uuid NOT NULL REFERENCES users(id),title varchar(150) NOT NULL,ingredients text NOT NULL,instructions text NOT NULL,calories integer CHECK(calories>=0),created_at timestamptz DEFAULT now());
CREATE TABLE IF NOT EXISTS kitchen_pantry(id uuid PRIMARY KEY DEFAULT gen_random_uuid(),user_id uuid NOT NULL REFERENCES users(id),ingredient varchar(150) NOT NULL,quantity varchar(100) NOT NULL,created_at timestamptz DEFAULT now());
CREATE INDEX IF NOT EXISTS kitchen_recipes_owner ON kitchen_recipes(user_id);
CREATE INDEX IF NOT EXISTS kitchen_pantry_owner ON kitchen_pantry(user_id);
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_secret text;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_enabled boolean NOT NULL DEFAULT false;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_last_step bigint NOT NULL DEFAULT -1;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_attempts integer NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN IF NOT EXISTS totp_locked_until timestamptz;
