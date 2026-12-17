#!/usr/bin/env bash
# Only pass through the useful bits of test output
grep -E "PASS|FAIL|Tests:|Errors:|Error|✗|✓" | tail -n 40
