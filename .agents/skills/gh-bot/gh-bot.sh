#!/usr/bin/env bash
# gh-bot.sh
#
# Single entry point for GitHub operations as the bot identity (habakuk-ai).
# Plain gh/git keep using the developer's own login; only the subcommands below
# run as the bot. The token is read from the DPAPI store only inside the function
# that needs it, passed to gh via the environment of that one call, never echoed
# and never put on a command line. Contains no secrets; safe to commit.
#
# Usage:
#   gh-bot.sh check
#   gh-bot.sh pr <branch> "<title>" ["<body>"]   # release/* or hotfix/* -> main; else develop (incl. the main -> develop back-merge)
#   gh-bot.sh comment <pr-number> "<text>"
#   gh-bot.sh comment <pr-number> --body-file <path>
#   gh-bot.sh list

# Git's bash.exe started from PowerShell/cmd has no /usr/bin on PATH (cygpath, tr, base64 missing).
PATH="/usr/bin:$PATH"

REPO="habakuk007/Gulo-link-in-bio-Wordpress-Plugin"
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# Windows path for powershell.exe: Git Bash has cygpath, WSL has wslpath.
winpath() {
  if command -v cygpath >/dev/null 2>&1; then cygpath -w "$1"
  elif command -v wslpath >/dev/null 2>&1; then wslpath -w "$1"
  else printf '%s' "$1"
  fi
}
GET_TOKEN="$(winpath "$DIR/get-token.ps1")"
# Upper bound per external step (seconds); a stalled TLS handshake must not hang forever.
STEP_TIMEOUT="${GH_BOT_TIMEOUT:-120}"
case "$STEP_TIMEOUT" in '' | *[!0-9]* | 0) STEP_TIMEOUT=120 ;; esac

# Explains a non-zero exit of a step; 124 is `timeout`'s code. Never prints output of the step.
step_failed() {
  if [ "$2" -eq 124 ]; then
    printf 'ERROR: %s timed out after %ss (GitHub or powershell.exe not responding; retry, or set GH_BOT_TIMEOUT)\n' "$1" "$STEP_TIMEOUT" >&2
  else
    printf 'ERROR: %s failed (exit code %s)\n' "$1" "$2" >&2
  fi
}

usage() {
  cat >&2 <<'EOF'
Usage:
  gh-bot.sh check                                verify the bot token
  gh-bot.sh pr <branch> "<title>" ["<body>" | --body-file <path>]  open a PR as the bot (base: develop, except release/* and hotfix/* -> main)
  gh-bot.sh comment <pr-number> "<text>"         comment on a PR as the bot
  gh-bot.sh comment <pr-number> --body-file <path>  comment on a PR as the bot (body from a file)
  gh-bot.sh list                                 list open PRs
EOF
  exit 64
}

# Prints one stored value; returns get-token.ps1's exit code (a pipe through tr would mask it).
get_value() {
  local out rc
  out="$(timeout -k 5 "$STEP_TIMEOUT" powershell.exe -NoProfile -ExecutionPolicy Bypass -File "$GET_TOKEN" -Value "$1")"; rc=$?
  [ "$rc" -eq 0 ] || { step_failed "reading the bot $1 (get-token.ps1)" "$rc"; return "$rc"; }
  printf '%s' "${out//$'\r'/}"
}

# Runs get-token.ps1 -Value Check; exits with its code on failure, passes WARNING output through.
preflight() {
  local out rc
  out="$(timeout -k 5 "$STEP_TIMEOUT" powershell.exe -NoProfile -ExecutionPolicy Bypass -File "$GET_TOKEN" -Value Check)"; rc=$?; out="${out//$'\r'/}"
  if [ "$rc" -ne 0 ]; then
    [ -z "$out" ] || printf '%s\n' "$out"
    # get-token.ps1 already explains its own exit codes 1 and 2; add a line only for timeouts and silent failures
    if [ "$rc" -eq 124 ] || [ -z "$out" ]; then step_failed "token preflight (get-token.ps1 -Value Check)" "$rc"; fi
    exit "$rc"
  fi
  case "$out" in
    *WARNING*) printf '%s\n' "$out" ;;
  esac
}

# Quote a value as a PowerShell double-quoted literal. Escapes backtick, $,
# double-quote and newlines so any argument (title, body, path with spaces)
# survives the round-trip through `powershell.exe -Command`.
ps_dquote() {
  local s="$1" BT
  BT=$(printf '\140')   # a backtick, without a literal backtick in this source
  s="${s//$BT/$BT$BT}"  # `  -> ``
  s="${s//\$/$BT\$}"    # $  -> `$
  s="${s//\"/$BT\"}"    # "  -> `"`
  s="${s//$'\n'/$BT n}" # newline -> `n
  printf '"%s"' "$s"
}

# Join the given arguments into a PowerShell-safe command fragment.
ps_args() {
  local out="" a
  for a in "$@"; do out+=" $(ps_dquote "$a")"; done
  printf '%s' "$out"
}

# Runs gh as the bot: the token lives only in the environment of this single
# call, never on a command line (other local processes can read command lines).
# WSL does not propagate GH_TOKEN to the Windows gh.exe unless it is listed in
# WSLENV (gh then falls back to the keyring/credential-manager login), so gh is
# run through powershell.exe with GH_TOKEN exported via WSLENV. Git Bash passes
# the environment on by itself. Only the non-secret gh arguments are placed in
# the -Command string.
bot_gh() {
  local token rc cmd
  token="$(get_value Token)" || { rc=$?; [ "$rc" -ne 0 ] || rc=1; return "$rc"; }
  [ -n "$token" ] || { echo "ERROR: empty bot token" >&2; return 1; }
  cmd="if (Test-Path Env:GITHUB_TOKEN) { Remove-Item Env:GITHUB_TOKEN };"
  cmd+=" gh$(ps_args "$@")"
  rc=0
  GH_TOKEN="$token" WSLENV="GH_TOKEN${WSLENV:+:$WSLENV}" timeout -k 5 "$STEP_TIMEOUT" powershell.exe -NoProfile -Command "$cmd" || rc=$?
  unset token
  [ "$rc" -eq 0 ] || step_failed "gh $1 $2" "$rc"  # only the fixed subcommand words; never pass user data as $1/$2
  return $rc
}

cmd_pr() {
  [ $# -ge 2 ] && [ $# -le 4 ] && [ -n "$1" ] && [ -n "$2" ] || usage
  # `--body-file` needs its path (exactly 4 args); a 4th arg without it is an error.
  if [ $# -eq 4 ] && [ "$3" != "--body-file" ]; then usage; fi
  if [ $# -eq 3 ] && [ "$3" = "--body-file" ]; then usage; fi
  local branch="$1" title="$2" base
  case "$branch" in
    release/*|hotfix/*) base="main" ;;  # release/X.Y.Z -> main is the release PR; main -> develop is the back-merge (default)
    *) base="develop" ;;
  esac
  [ "$branch" != "$base" ] || { printf 'ERROR: head and base are both %s; nothing to merge (the release PR is opened from release/X.Y.Z)
' "$branch" >&2; exit 64; }
  # Optional body: a 3rd positional arg, or `--body-file <path>` (4th).
  if [ $# -eq 4 ] && [ "$3" = "--body-file" ]; then
    # Resolve the body file for this (WSL / Git-Bash) shell and the Windows
    # gh.exe, mirroring the comment --body-file handling.
    local check_path win_path drv rest
    case "$4" in
      [A-Za-z]:\\*|[A-Za-z]:/*)
        drv="${4:0:1}"; rest="${4:2}"
        rest="${rest//\\//}"
        rest="${rest#/}"
        if command -v cygpath >/dev/null 2>&1; then check_path="$(cygpath -u "$4")"
        else check_path="/mnt/$(printf '%s' "$drv" | tr '[:upper:]' '[:lower:]')/$rest"; fi
        win_path="$4"
        ;;
      *)
        check_path="$4"
        win_path="$(winpath "$4")"
        ;;
    esac
    [ -f "$check_path" ] || { printf 'ERROR: --body-file: %s not found (pass a relative path such as ./body.md, or a path this shell can reach)\n' "$4" >&2; exit 64; }
    bot_gh pr create --repo "$REPO" --head "$branch" --base "$base" --title "$title" --body-file "$win_path"
    return
  fi
  if [ $# -eq 3 ]; then
    bot_gh pr create --repo "$REPO" --head "$branch" --base "$base" --title "$title" --body "$3"
  else
    bot_gh pr create --repo "$REPO" --head "$branch" --base "$base" --title "$title"
  fi
}

cmd_comment() {
  [ -n "$1" ] || usage
  case "$1" in *[!0-9]*) usage ;; esac
  # comment <pr> --body-file <path>  -> body read from a file (avoids arg mangling)
  if [ $# -eq 3 ] && [ "$2" = "--body-file" ]; then
    # Resolve the body file for this (WSL / Git-Bash) shell and for the Windows
    # gh.exe. The existence check runs in this Linux shell, so:
    #   - a relative path or a WSL path is stat-able as-is and is converted to a
    #     Windows path for gh.exe by winpath();
    #   - an absolute Windows path (C:\… / C:/…) is mapped into the WSL namespace
    #     (/mnt/<drive>/…) so the existence check passes, and is handed to gh.exe
    #     verbatim (it accepts that form).
    local body="$3" check_path win_path drv rest
    case "$body" in
      [A-Za-z]:\\*|[A-Za-z]:/*)
        drv="${body:0:1}"; rest="${body:2}"
        rest="${rest//\\//}"
        rest="${rest#/}"
        if command -v cygpath >/dev/null 2>&1; then check_path="$(cygpath -u "$body")"
        else check_path="/mnt/$(printf '%s' "$drv" | tr '[:upper:]' '[:lower:]')/$rest"; fi
        win_path="$body"
        ;;
      *)
        check_path="$body"
        win_path="$(winpath "$body")"
        ;;
    esac
    [ -f "$check_path" ] || { printf 'ERROR: --body-file: %s not found (pass a relative path such as ./body.md, or a path this shell can reach)\n' "$body" >&2; exit 64; }
    bot_gh pr comment "$1" --repo "$REPO" --body-file "$win_path"
    return
  fi
  # comment <pr> "<text>"  -> body passed as an argument
  [ $# -eq 2 ] && [ -n "$2" ] || usage
  bot_gh pr comment "$1" --repo "$REPO" --body "$2"
}

cmd_list() {
  bot_gh pr list --repo "$REPO" --state open
}

[ $# -ge 1 ] || usage
sub="$1"; shift
case "$sub" in
  check)   [ $# -eq 0 ] || usage; timeout -k 5 "$STEP_TIMEOUT" powershell.exe -NoProfile -ExecutionPolicy Bypass -File "$GET_TOKEN" -Value Check | tr -d '\r'; rc="${PIPESTATUS[0]}"
           [ "$rc" -eq 0 ] || step_failed "token check (get-token.ps1 -Value Check)" "$rc"; exit "$rc" ;;
  pr)      preflight; cmd_pr "$@" ;;
  comment) preflight; cmd_comment "$@" ;;
  list)    [ $# -eq 0 ] || usage; preflight; cmd_list ;;
  *)       usage ;;
esac
