#!/bin/bash
# Runs in the background, never blocks Azure's startup sequence.
(
  for i in $(seq 1 30); do
    if [ -f /etc/nginx/sites-enabled/default ]; then
      cp /home/site/wwwroot/deploy/nginx-default.conf /etc/nginx/sites-enabled/default
      nginx -t && (service nginx reload || nginx -s reload)
      break
    fi
    sleep 2
  done
) &
disown
exit 0