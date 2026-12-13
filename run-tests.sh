#!/usr/bin/env bash

set -e

if [ ! -f tests/_data/certificate-cert.pem ] || [ ! -f tests/_data/certificate-key.key ]; then
    ./tests/generate-certificate.sh
fi

./vendor/bin/codecept run
