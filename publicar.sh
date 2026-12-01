#!/usr/bin/env bash
set -Eeuo pipefail

repo_root="$(git rev-parse --show-toplevel 2>/dev/null)" || {
    printf 'Erro: execute este script dentro de um repositório Git.\n' >&2
    exit 1
}
cd "$repo_root"

if [[ "$#" -gt 1 ]]; then
    printf 'Uso: bash publicar.sh [mensagem do commit]\n' >&2
    exit 2
fi

commit_message="${1:-}"
if [[ -z "$commit_message" ]]; then
    read -r -p 'Mensagem do commit: ' commit_message
fi
if [[ -z "${commit_message//[[:space:]]/}" ]]; then
    printf 'Erro: a mensagem do commit não pode ficar vazia.\n' >&2
    exit 2
fi

branch="$(git branch --show-current)"
if [[ -z "$branch" ]]; then
    printf 'Erro: HEAD está destacado; troque para uma branch antes de publicar.\n' >&2
    exit 1
fi
if ! git remote get-url origin >/dev/null 2>&1; then
    printf 'Erro: não encontrei um remoto chamado origin.\n' >&2
    exit 1
fi

ignored_tracked="$(git ls-files -ci --exclude-standard)"
if [[ -n "$ignored_tracked" ]]; then
    printf 'Erro: estes arquivos estão rastreados pelo Git, mas deveriam ser ignorados:\n%s\n' "$ignored_tracked" >&2
    printf 'Remova-os do índice ou corrija as regras de ignore antes de publicar.\n' >&2
    exit 1
fi

tracked_env_files="$(git ls-files | awk '
    /(^|\/)\.env($|\.)/ && $0 !~ /(^|\/)\.env\.example$/ { print }
')"
if [[ -n "$tracked_env_files" ]]; then
    printf 'Erro: encontrei arquivos .env rastreados que não são exemplos:\n%s\n' "$tracked_env_files" >&2
    printf 'Remova-os do índice e confira se nenhum segredo foi publicado anteriormente.\n' >&2
    exit 1
fi

git add -A

if git diff --cached --quiet; then
    printf 'Nada para commitar.\n'
    exit 0
fi

if ! git diff --cached --check; then
    printf 'Erro: a revisão encontrou problemas de whitespace no conteúdo preparado.\n' >&2
    exit 1
fi

printf '\nBranch: %s\n' "$branch"
printf 'Arquivos preparados:\n'
git diff --cached --name-status
printf '\nResumo:\n'
git diff --cached --stat
printf '\nRevise o conteúdo com "git diff --cached" antes de confirmar.\n'
read -r -p 'Digite SIM para criar o commit e enviar para origin: ' confirmation
if [[ "$confirmation" != 'SIM' ]]; then
    printf 'Cancelado. As mudanças continuam preparadas no Git, sem commit ou push.\n'
    exit 0
fi

git commit -m "$commit_message"
git push origin "$branch"
printf 'Commit enviado para origin/%s.\n' "$branch"