#!/bin/sh
set -eu

TARGETS="${TARGETS:-http://172.28.0.10 http://172.28.0.11}"
INTERVAL_SECONDS="${INTERVAL_SECONDS:-3}"
UA="SeminarClient-Benign/1.0"

echo "Starting benign client loop (interval=${INTERVAL_SECONDS}s)..."

counter=0
while true; do
  if [ $((counter % 2)) -eq 0 ]; then
    category="books"
  else
    category="hardware"
  fi

  for target in $TARGETS; do
    code=$(curl -sS -o /dev/null -w "%{http_code}" -A "$UA" "${target}/items?category=${category}" || echo "ERR")
    echo "[$(date -u +%H:%M:%S)] BENIGN GET ${target}/items?category=${category} -> HTTP ${code}"
  done

  counter=$((counter + 1))
  sleep "$INTERVAL_SECONDS"
done
