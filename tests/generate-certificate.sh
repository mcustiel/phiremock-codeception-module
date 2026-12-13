#!/usr/bin/env bash

set -euo pipefail

script_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
data_dir="${script_dir}/_data"

mkdir -p "${data_dir}"

openssl req -x509 \
    -newkey rsa:2048 \
    -nodes \
    -days 1 \
    -subj "/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" \
    -keyout "${data_dir}/certificate-key.key" \
    -out "${data_dir}/certificate-cert.pem"
