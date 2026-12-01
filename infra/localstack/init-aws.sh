#!/bin/bash
set -e

REGION="${DEFAULT_REGION:-ap-southeast-1}"

echo "[OceanGo LocalStack] Provisioning S3 buckets..."
awslocal s3 mb s3://oceango-documents --region "$REGION" || true
awslocal s3 mb s3://oceango-avatars --region "$REGION" || true
awslocal s3 mb s3://oceango-exports --region "$REGION" || true

# Configure CORS for direct browser/mobile Presigned URL uploads
awslocal s3api put-bucket-cors --bucket oceango-documents --cors-configuration '{
  "CORSRules": [{
    "AllowedHeaders": ["*"],
    "AllowedMethods": ["GET", "PUT", "POST", "HEAD"],
    "AllowedOrigins": ["http://localhost:3000", "http://127.0.0.1:3000"],
    "ExposeHeaders": ["ETag"]
  }]
}'

echo "[OceanGo LocalStack] Provisioning SQS queues..."
awslocal sqs create-queue --queue-name cert-expiry-queue --region "$REGION" || true
awslocal sqs create-queue --queue-name ocr-jobs-queue --region "$REGION" || true
awslocal sqs create-queue --queue-name ais-events-queue --region "$REGION" || true
awslocal sqs create-queue --queue-name payroll-pdf-queue --region "$REGION" || true

echo "[OceanGo LocalStack] Provisioning EventBridge bus..."
awslocal events create-event-bus --name oceango-events --region "$REGION" || true

AIS_QUEUE_ARN="arn:aws:sqs:${REGION}:000000000000:ais-events-queue"
awslocal events put-rule \
  --name route-ais-geofence-events \
  --event-bus-name oceango-events \
  --event-pattern '{"source":["oceango.ais"]}' \
  --region "$REGION" || true

awslocal events put-targets \
  --rule route-ais-geofence-events \
  --event-bus-name oceango-events \
  --targets "Id=ais-sqs-target,Arn=${AIS_QUEUE_ARN}" \
  --region "$REGION" || true

echo "[OceanGo LocalStack] Verifying SES sender identity..."
awslocal ses verify-email-identity --email-address noreply@oceango.local --region "$REGION" || true

echo "[OceanGo LocalStack] Initialization complete!"
