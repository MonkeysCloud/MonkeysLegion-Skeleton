# Shared assertions for the single-worker, sequential smoke tests.
# Call check_worker with the header file and expected request cap after each request.
boot='' previous=0 replacements=0
check_worker() {
    local headers=$1 cap=$2 current sequence
    current=$(awk 'tolower($1) == "x-ml-worker-boot:" { sub(/\r$/, "", $2); print $2 }' "$headers")
    sequence=$(awk 'tolower($1) == "x-ml-worker-request:" { sub(/\r$/, "", $2); print $2 }' "$headers")
    if ! [[ $current =~ ^[0-9a-f]{32}$ && $sequence =~ ^[1-9][0-9]{0,2}$ ]] || (( sequence > cap )); then
        echo 'Missing or invalid worker boot/request headers.' >&2
        return 1
    fi
    if [[ -n $boot ]]; then
        if (( previous == cap )); then
            if [[ $current == "$boot" || $sequence != 1 ]]; then
                echo "Expected a new worker at request 1 after request $cap." >&2
                return 1
            fi
            replacements=$((replacements + 1))
        elif [[ $current != "$boot" || $sequence != "$((previous + 1))" ]]; then
            echo "Expected the same worker at request $((previous + 1))." >&2
            return 1
        fi
    fi
    boot=$current previous=$sequence
}
