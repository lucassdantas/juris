# Ambiente de desenvolvimento (Windows, sem Docker)

Dev roda nativo no Windows; **produção roda em Docker na VPS** (ver [hospedagem e custos](../infra/hospedagem-e-custos.md)). O código não depende do sistema operacional — só configuração.

## O que está instalado

| Ferramenta | Versão | Onde |
|---|---|---|
| PHP | 8.5.8 | `%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.8.5_...` (instalado via `winget`) |
| Composer | 2.10 | `%USERPROFILE%\bin\composer.bat` (shim para `composer.phar`) |
| Node | 24 LTS | PATH global |

O `php.ini` já está configurado com as extensões que o Laravel exige: `pdo_pgsql`, `pdo_sqlite`, `mbstring`, `curl`, `intl`, `gd`, `zip`, `fileinfo`, `openssl`, `bcmath`.

Se `php` ou `composer` não forem reconhecidos, **abra um terminal novo** (o PATH só é lido na abertura). Persistindo, rode uma vez por sessão no PowerShell:

```powershell
$env:Path = "$env:USERPROFILE\bin;$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.5_Microsoft.Winget.Source_8wekyb3d8bbwe;$env:Path"
```

## Banco de dados

- **Testes:** SQLite em memória (`phpunit.xml`) — instantâneo, sem instalar nada.
- **CI e produção:** PostgreSQL 16. O CI roda a suíte inteira contra Postgres a cada push, então uma diferença entre bancos é pega antes do deploy.
- **Dev local:** SQLite por padrão (`database/database.sqlite`). Para desenvolver contra Postgres, instale-o e ajuste `DB_*` no `.env` — as migrations são portáveis de propósito.

## Comandos do dia a dia

```bash
composer dev        # servidor + vite + fila, tudo junto
php artisan test    # suíte completa
vendor/bin/pint     # formata o PHP
npm run types       # checagem TypeScript
php artisan migrate:fresh --seed   # recria o banco com o cenário de demonstração
```

## Pastas que não fazem parte do projeto

`old/` é o material de referência da tentativa anterior. Está no `.gitignore`, excluída do Pint e fora do `tsconfig`. Não editar — serve só de consulta.
