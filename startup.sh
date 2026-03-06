# #!/bin/bash

# echo "Setting Laravel public directory for Azure"

# export APP_ROOT=/home/site/wwwroot
# export DOCUMENT_ROOT=$APP_ROOT/public

# # IMPORTANT: Do NOT start nginx or php-fpm on Azure
# exit 0
#!/bin/bash

#!/bin/bash

echo "Overriding Azure default NGINX config..."

# Remove Azure default config
rm -f /etc/nginx/conf.d/default.conf

# Copy our custom config
cp /home/site/wwwroot/nginx.conf /etc/nginx/conf.d/app.conf

# Validate and restart
nginx -t || exit 1
service nginx restart

