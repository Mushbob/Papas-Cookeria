# Papa's Cookeria
## CIS3100 Final Project
An AI-powered culinary workspace for organizing recipes, managing pantry ingredients, analyzing food images and retrieving culinary information.
## Live Application
https://cookeria-local-app-138972124528.us-central1.run.app
## Features
- User registration and Google Authenticator TOTP authentication
- Smart asset library with asynchronous AI processing
- Native Google Vertex AI PHP SDK integration
- AI-generated culinary summaries and structured JSON metadata
- Keyword, semantic and cross-modal search
- PostgreSQL pgvector embeddings with 768 and 1408 dimensions and HNSW indexes
- Personal recipe collection, estimated calories and pantry management
## Architecture
Browser -> Cloud Run App Processor -> Cloud Storage and Cloud SQL -> Pub/Sub -> Private Cloud Run AI Worker -> Vertex AI -> Cloud SQL.
## Technologies
PHP 8.3, Apache, Docker, Docker Compose, PostgreSQL 16, pgvector, Google Cloud Run, Cloud SQL, Cloud Storage, Pub/Sub, Vertex AI, Secret Manager, Artifact Registry and Cloud Build.
## Local Setup
1. Install Docker Desktop, Git and Google Cloud CLI.
2. Copy .env.example to .env and configure a local database password.
3. Configure Google Application Default Credentials for Vertex AI.
4. Set APP_PORT=8185 and run docker compose up -d --build.
5. Open http://localhost:8185.
6. Register and configure Google Authenticator.
7. Stop services with docker compose down.
## Security
Non-root containers, password hashing, TOTP authentication, CSRF protection, private storage, authenticated Pub/Sub delivery, dedicated runtime service accounts and Secret Manager database credentials.
## CI/CD
cloudbuild.yaml defines automated container builds, Artifact Registry pushes and Cloud Run updates. The GitHub main-branch trigger requires configuration in Google Cloud Build.
## Testing
Local authentication, image analysis, vector storage, semantic retrieval, cross-modal retrieval, recipes and pantry management were tested. Cloud infrastructure was deployed and the production image upload issue was resolved.
## Commercialization
Papa's Cookeria provides a unified culinary workspace with AI-assisted recipe discovery and personal kitchen organization. All members have equal access to cooking and AI tools.
## Known Limitations
PDF and audio AI processing require further verification. Cloud sessions are not durable across container restarts. Social community and reward features remain future enhancements.
## Author
Caleb Pae - CIS3100

Automatic deployment is configured for pushes to the main branch.

## Administration
Administrators can promote, demote, suspend and reactivate users, view 2FA enrollment status and account creation dates.
