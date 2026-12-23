#!/bin/sh
set -eu

TARGET_VULN="${TARGET_VULN:-http://172.28.0.10}"
TARGET_SAFE="${TARGET_SAFE:-http://172.28.0.11}"
UA="SeminarClient-UntrustedTest/1.0"

run_case() {
  label="$1"
  base_url="$2"
  query_value="$3"

  echo "----------------------------------------"
  echo "Case: ${label}"
  echo "Target: ${base_url}/items?category=${query_value}"
  curl -sS -i -A "$UA" -G --data-urlencode "category=${query_value}" "${base_url}/items"
  echo ""
}

echo "=== SQL Injection Observation Demo (Isolated Local Lab) ==="
echo "Sending identical test inputs to vulnerable (172.28.0.10) and safe (172.28.0.11) servers."

# 1. Baseline valid request from test container
run_case "Valid category check (vulnerable)" "$TARGET_VULN" "books"
run_case "Valid category check (safe)" "$TARGET_SAFE" "books"

# 2. Malformed quote input (shows verbose SQL error vs safe handling)
run_case "Malformed quote input (vulnerable)" "$TARGET_VULN" "books'"
run_case "Malformed quote input (safe)" "$TARGET_SAFE" "books'"

# 3. Tautology input (demonstrates logic bypass returning restricted dummy rows)
run_case "Boolean tautology input (vulnerable)" "$TARGET_VULN" "' OR '1'='1"
run_case "Boolean tautology input (safe)" "$TARGET_SAFE" "' OR '1'='1"

echo "=== Demo complete. Inspect ./captures/vuln.pcap and ./captures/safe.pcap in Wireshark. ==="
