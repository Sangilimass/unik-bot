# Deploying to Vercel

## Prerequisites

1. A Vercel account
2. Git repository with your code
3. MySQL database (Vercel doesn't provide MySQL, so you'll need an external service like PlanetScale, AWS RDS, etc.)

## Deployment Steps

1. Push your code to a Git repository (GitHub, GitLab, or Bitbucket)

2. Log in to your Vercel account

3. Click "New Project"

4. Import your Git repository

5. Configure the project:
   - Framework Preset: Other
   - Build Command: Leave empty
   - Output Directory: Leave empty
   - Install Command: `cd plain-php && composer install --no-dev`

6. Add Environment Variables:
   - Copy all variables from `.env.example` to Vercel's environment variables section
   - Update the values for your production environment
   - Make sure to set up the database connection to your external MySQL database

7. Deploy

## Important Notes

1. **Database**: Vercel doesn't provide MySQL databases. You need to use an external service like:
   - PlanetScale (has a free tier)
   - AWS RDS
   - DigitalOcean Managed MySQL
   - Railway.app

2. **Background Processes**: Vercel doesn't support long-running processes like the polling script. You'll need to:
   - Set up a separate server for running the polling script
   - Use a cron job service like EasyCron or Cronitor
   - Consider using AWS Lambda or similar serverless functions with scheduled triggers

3. **File Storage**: Vercel's filesystem is read-only in production. If your app needs to write files, use:
   - AWS S3
   - Cloudinary
   - Other cloud storage solutions

4. **Limitations**:
   - Vercel functions have a maximum execution time of 10 seconds on the free plan
   - Memory is limited to 1024MB on the free plan
   - Cold starts may occur if your function isn't frequently accessed

## Troubleshooting

1. If you see "Page not found" errors, check:
   - Your `vercel.json` configuration
   - The `api/index.php` file
   - Vercel deployment logs

2. For database connection issues:
   - Verify your database credentials
   - Ensure your database allows connections from Vercel's IP ranges
   - Check if your database service is running

3. For other issues, check the Vercel deployment logs and function logs in the Vercel dashboard.