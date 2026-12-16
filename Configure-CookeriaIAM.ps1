$ErrorActionPreference = 'Stop'
if ((Get-Location).Path -ne 'C:\Papas-Cookeria-Local') { throw 'Run from C:\Papas-Cookeria-Local' }
$project = 'papas-cookeria-cis3100'
$bucket = 'gs://papas-cookeria-cis3100-local-assets'
$topic = 'cookeria-local-uploads'
$app = 'serviceAccount:cookeria-local-app-sa@papas-cookeria-cis3100.iam.gserviceaccount.com'
$worker = 'serviceAccount:cookeria-local-worker-sa@papas-cookeria-cis3100.iam.gserviceaccount.com'
function Invoke-Gcloud {
    & gcloud.cmd @args
    if ($LASTEXITCODE -ne 0) { throw "gcloud failed: $($args[0]) $($args[1])" }
}
Invoke-Gcloud storage buckets add-iam-policy-binding $bucket "--member=$app" --role=roles/storage.objectCreator "--project=$project" --quiet
Invoke-Gcloud storage buckets add-iam-policy-binding $bucket "--member=$worker" --role=roles/storage.objectViewer "--project=$project" --quiet
Invoke-Gcloud pubsub topics add-iam-policy-binding $topic "--member=$app" --role=roles/pubsub.publisher "--project=$project" --quiet
Invoke-Gcloud projects add-iam-policy-binding $project "--member=$worker" --role=roles/aiplatform.user --condition=None --quiet
foreach ($member in @($app,$worker)) {
    Invoke-Gcloud projects add-iam-policy-binding $project "--member=$member" --role=roles/cloudsql.client --condition=None --quiet
}
Write-Host 'Initial runtime IAM permissions configured. No new infrastructure created.' -ForegroundColor Green
