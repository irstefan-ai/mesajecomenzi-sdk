# mesajecomenzi CLI

Notificări WhatsApp pentru comenzi, direct din terminal. Necesită Node.js 18.17+ și o cheie API `wf_live_...`
din dashboard (Integrări & API).

```bash
npx mesajecomenzi login            # sau: node mesajecomenzi.mjs login
npx mesajecomenzi status
npx mesajecomenzi templates
npx mesajecomenzi messages --status failed --limit 10
npx mesajecomenzi send --to "0740 123 456" --template order_confirmation --var Andrei --var "#4821" --var "289 RON"
```

Fără npm: `curl -o mesajecomenzi.mjs https://mesajecomenzi.ro/cli.mjs` și rulează `node mesajecomenzi.mjs --help`.

- `--json` pentru scripturi, `--yes` pentru trimitere fără confirmare.
- Cheia se salvează în `%APPDATA%\mesajecomenzi\config.json` (Windows) sau `~/.config/mesajecomenzi/config.json`,
  ori se dă prin `MESAJECOMENZI_API_KEY`.
- Cât timp numărul WhatsApp e în mod test, mesajele sunt simulate și nu ajung la clienți.
