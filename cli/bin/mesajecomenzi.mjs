#!/usr/bin/env node
// mesajeComenzi CLI: notificări WhatsApp pentru comenzi, din terminal. Necesită Node.js 18+.
import { mkdir, readFile, rm, writeFile } from "node:fs/promises";
import { homedir } from "node:os";
import { join } from "node:path";
import { createInterface } from "node:readline/promises";
import { stdin, stdout, env, argv, exit, platform } from "node:process";

const VERSION = "1.0.1";
const DEFAULT_BASE = "https://mesajecomenzi.ro";
const configDir = platform === "win32" ? join(env.APPDATA ?? join(homedir(), "AppData", "Roaming"), "mesajecomenzi") : join(env.XDG_CONFIG_HOME ?? join(homedir(), ".config"), "mesajecomenzi");
const configFile = join(configDir, "config.json");

const HELP = `mesajecomenzi ${VERSION} · notificări WhatsApp pentru comenzi

Utilizare: mesajecomenzi <comandă> [opțiuni]

Comenzi:
  login [--key wf_live_...]       Salvează cheia API (din Integrări & API)
  logout                          Șterge cheia salvată
  status                          Planul, mesajele folosite și starea WhatsApp
  templates                       Șabloanele și statusul aprobării Meta
  messages [--status s] [--limit n] [--order id]
                                  Ultimele mesaje (status: queued, sent, delivered, read, failed)
  message <id>                    Detaliile unui mesaj
  send --to <telefon> --template <nume> [--var valoare ...]
       [--name nume] [--order id] [--value suma] [--store id] [--idempotency cheie] [--yes]
                                  Trimite un șablon aprobat (cere confirmare fără --yes)

Opțiuni generale:
  --json                          Rezultatul în JSON
  --base-url <url>                Altă adresă decât ${DEFAULT_BASE}
  -h, --help / -v, --version

Cheia se poate da și prin variabila MESAJECOMENZI_API_KEY.`;

function parseArgs(list) {
  const positional = [];
  const options = { var: [] };
  for (let i = 0; i < list.length; i += 1) {
    const arg = list[i];
    if (arg === "-h") options.help = true;
    else if (arg === "-v") options.version = true;
    else if (arg.startsWith("--")) {
      const [name, inline] = arg.slice(2).split(/=(.*)/s);
      const flag = ["json", "yes", "help", "version"].includes(name);
      const value = flag ? true : inline ?? list[++i];
      if (!flag && value === undefined) throw new Error(`Lipsește valoarea pentru --${name}.`);
      if (name === "var") options.var.push(value);
      else options[name] = value;
    } else positional.push(arg);
  }
  return { command: positional[0], rest: positional.slice(1), options };
}

async function readConfig() {
  try {
    return JSON.parse(await readFile(configFile, "utf8"));
  } catch {
    return {};
  }
}

async function apiKey(options) {
  const key = options.key ?? env.MESAJECOMENZI_API_KEY ?? (await readConfig()).api_key;
  if (!key) throw new Error("Nu ești autentificat. Rulează: mesajecomenzi login");
  return key;
}

async function baseUrl(options) {
  return String(options["base-url"] ?? env.MESAJECOMENZI_BASE_URL ?? (await readConfig()).base_url ?? DEFAULT_BASE).replace(/\/+$/, "");
}

async function request(options, path, init = {}) {
  const response = await fetch((await baseUrl(options)) + path, {
    ...init,
    headers: {
      Authorization: `Bearer ${await apiKey(options)}`,
      Accept: "application/json",
      "User-Agent": `mesajecomenzi-cli/${VERSION}`,
      ...(init.body ? { "Content-Type": "application/json" } : {}),
      ...init.headers,
    },
    signal: AbortSignal.timeout(30000),
  });
  const data = await response.json().catch(() => ({}));
  if (!response.ok && !(response.status === 502 && data.id)) throw new Error(data.error ?? `Cerere eșuată (HTTP ${response.status}).`);
  return data;
}

function table(rows, columns) {
  if (!rows.length) return "Nimic de afișat.";
  const widths = columns.map(([key, label]) => Math.min(40, Math.max(label.length, ...rows.map((row) => String(row[key] ?? "").length))));
  const line = (values) => values.map((value, i) => String(value ?? "").slice(0, widths[i]).padEnd(widths[i])).join("  ");
  return [line(columns.map(([, label]) => label)), line(widths.map((w) => "-".repeat(w))), ...rows.map((row) => line(columns.map(([key]) => row[key])))].join("\n");
}

async function confirm(question) {
  if (!stdin.isTTY) throw new Error("Confirmarea cere un terminal interactiv. Adaugă --yes ca să trimiți fără întrebare.");
  const rl = createInterface({ input: stdin, output: stdout });
  try {
    return /^(d|da|y|yes)$/i.test((await rl.question(`${question} [d/N] `)).trim());
  } finally {
    rl.close();
  }
}

const print = (options, data, text) => console.log(options.json ? JSON.stringify(data, null, 2) : text);

const COMMANDS = {
  async login(rest, options) {
    let key = options.key ?? rest[0];
    if (!key) {
      if (!stdin.isTTY) throw new Error("Dă cheia cu --key wf_live_...");
      const rl = createInterface({ input: stdin, output: stdout });
      key = (await rl.question("Cheia API (wf_live_...): ")).trim();
      rl.close();
    }
    if (!/^wf_live_[a-f0-9]{32}$/i.test(key)) throw new Error("Cheia trebuie să arate ca wf_live_ urmat de 32 de caractere.");
    const account = await request({ ...options, key }, "/api/v1/account");
    await mkdir(configDir, { recursive: true });
    const config = { api_key: key, ...(options["base-url"] ? { base_url: options["base-url"] } : {}) };
    await writeFile(configFile, JSON.stringify(config, null, 2), { mode: 0o600 });
    print(options, { saved: true, organization: account.organization }, `Autentificat pentru ${account.organization}. Cheia e salvată în ${configFile}.`);
  },

  async logout(_rest, options) {
    await rm(configFile, { force: true });
    print(options, { removed: true }, "Cheia salvată a fost ștearsă.");
  },

  async status(_rest, options) {
    const a = await request(options, "/api/v1/account");
    const limit = a.monthly_limit === null ? "nelimitat" : a.monthly_limit;
    const whatsapp = !a.whatsapp ? "neconectat" : a.whatsapp.mode === "live" ? `${a.whatsapp.phone} · live · calitate ${a.whatsapp.quality ?? "-"}` : `${a.whatsapp.phone} · MOD TEST (mesajele sunt simulate)`;
    print(options, a, [
      `Organizație:  ${a.organization}`,
      `Plan:         ${a.plan} (${a.subscription_status}${a.trial_ends_at ? `, probă până la ${a.trial_ends_at.slice(0, 10)}` : ""})`,
      `Mesaje luna:  ${a.messages_this_month} / ${limit}`,
      `WhatsApp:     ${whatsapp}`,
    ].join("\n"));
  },

  async templates(_rest, options) {
    const { data } = await request(options, "/api/v1/templates");
    print(options, data, table(data, [["name", "NUME"], ["language", "LIMBĂ"], ["status", "STATUS"], ["variables", "VARIABILE"], ["display_name", "DENUMIRE"]]));
  },

  async messages(_rest, options) {
    const query = new URLSearchParams();
    if (options.limit) query.set("limit", options.limit);
    if (options.status) query.set("status", options.status);
    if (options.order) query.set("order_id", options.order);
    const { data } = await request(options, `/api/v1/messages${query.size ? `?${query}` : ""}`);
    const rows = data.map((m) => ({ ...m, created_at: m.created_at?.slice(0, 16).replace("T", " "), reply: m.customer_reply ?? "" }));
    print(options, data, table(rows, [["created_at", "DATA"], ["to", "TELEFON"], ["template", "ȘABLON"], ["status", "STATUS"], ["reply", "RĂSPUNS"], ["id", "ID"]]));
  },

  async message(rest, options) {
    if (!rest[0]) throw new Error("Dă ID-ul mesajului: mesajecomenzi message <id>");
    const m = await request(options, `/api/v1/messages/${encodeURIComponent(rest[0])}`);
    print(options, m, Object.entries(m).filter(([, value]) => value !== null && value !== "").map(([key, value]) => `${key.padEnd(14)} ${value}`).join("\n"));
  },

  async send(_rest, options) {
    if (!options.to || !options.template) throw new Error("Folosire: mesajecomenzi send --to <telefon> --template <nume> [--var valoare ...]");
    const body = {
      to: options.to,
      template: options.template,
      variables: options.var,
      ...(options.name ? { name: options.name } : {}),
      ...(options.order ? { order_id: options.order } : {}),
      ...(options.value ? { order_value: Number(options.value) } : {}),
      ...(options.store ? { store_id: options.store } : {}),
    };
    if (!options.yes) {
      const summary = `Trimit șablonul "${body.template}" către ${body.to}${body.variables.length ? ` cu ${body.variables.join(", ")}` : ""}.`;
      if (!(await confirm(`${summary} Continui?`))) return print(options, { sent: false }, "Anulat.");
    }
    const result = await request(options, "/api/v1/messages/send", {
      method: "POST",
      body: JSON.stringify(body),
      headers: options.idempotency ? { "Idempotency-Key": options.idempotency } : {},
    });
    const note = [result.duplicate && "duplicat, nu s-a retrimis", result.simulated && "simulat: WhatsApp e în mod test"].filter(Boolean).join("; ");
    print(options, result, `Mesaj ${result.status}${note ? ` (${note})` : ""}. ID: ${result.id}${result.error ? `\nEroare: ${result.error}` : ""}`);
  },
};

async function main() {
  const { command, rest, options } = parseArgs(argv.slice(2));
  if (options.version) return console.log(VERSION);
  if (options.help || !command) return console.log(HELP);
  const run = COMMANDS[command];
  if (!run) throw new Error(`Comandă necunoscută: ${command}. Rulează mesajecomenzi --help.`);
  await run(rest, options);
}

main().catch((error) => {
  console.error(`Eroare: ${error.message}`);
  exit(1);
});
