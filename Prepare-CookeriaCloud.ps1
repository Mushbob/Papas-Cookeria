$ErrorActionPreference = 'Stop'
$Project = 'papas-cookeria-cis3100'
$Region = 'us-central1'
if ((Get-Location).Path -ne 'C:\Papas-Cookeria-Local') { throw 'Run from C:\Papas-Cookeria-Local only.' }
function Invoke-Gcloud {
    & gcloud.cmd @args
    if ($LASTEXITCODE -ne 0) { throw "gcloud command failed: $($args[0]) $($args[1])" }
}
function Ensure-Resource($Existing, $Name, [scriptblock]$Create) {
    if ($Existing -contains $Name) { Write-Host "Already exists: $Name" } else { & $Create }
}
$billing = Invoke-Gcloud billing projects describe $Project '--format=value(billingEnabled)'
if ($billing -notmatch '^True$') { throw 'Billing is not enabled.' }
Invoke-Gcloud services enable run.googleapis.com sqladmin.googleapis.com storage.googleapis.com pubsub.googleapis.com aiplatform.googleapis.com cloudbuild.googleapis.com artifactregistry.googleapis.com secretmanager.googleapis.com iam.googleapis.com "--project=$Project" --quiet
$repos = @(Invoke-Gcloud artifacts repositories list "--location=$Region" "--project=$Project" '--format=value(name.basename())')
Ensure-Resource $repos 'cookeria-local-images' { Invoke-Gcloud artifacts repositories create cookeria-local-images --repository-format=docker "--location=$Region" "--project=$Project" --quiet }
$accounts = @(Invoke-Gcloud iam service-accounts list "--project=$Project" '--format=value(email)')
foreach ($name in @('cookeria-local-app-sa','cookeria-local-worker-sa')) {
    Ensure-Resource $accounts "$name@$Project.iam.gserviceaccount.com" { Invoke-Gcloud iam service-accounts create $name "--display-name=$name" "--project=$Project" --quiet }
}
$bucket = "gs://$Project-local-assets"
$buckets = @(Invoke-Gcloud storage buckets list "--project=$Project" '--format=value(name)')
Ensure-Resource $buckets "$Project-local-assets" { Invoke-Gcloud storage buckets create $bucket "--project=$Project" "--location=$Region" --uniform-bucket-level-access --public-access-prevention --quiet }
$topics = @(Invoke-Gcloud pubsub topics list "--project=$Project" '--format=value(name.basename())')
Ensure-Resource $topics 'cookeria-local-uploads' { Invoke-Gcloud pubsub topics create cookeria-local-uploads "--project=$Project" --quiet }
Write-Host 'Cloud foundation prepared. No Cloud SQL instance, Cloud Run service, or subscription created.'
Invoke-Gcloud artifacts repositories list "--location=$Region" "--project=$Project"
Invoke-Gcloud storage buckets list "--project=$Project"
Invoke-Gcloud pubsub topics list "--project=$Project"
Invoke-Gcloud iam service-accounts list "--project=$Project" '--filter=email:cookeria-local-'
