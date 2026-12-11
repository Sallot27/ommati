// رفيق الطاعة — ويدجت الشاشة الرئيسية (لتطبيق Scriptable المجاني على الآيفون)
// الحجم الصغير: اكتبي في «Parameter» واحدة من: prayer أو wird أو hifz أو adhkar
// الحجم المتوسط: المواقيت كلها مع الشروق · الحجم الكبير: المواقيت وأعمال اليوم
const URL = "__URL__";

const C = {
  bg: Color.dynamic(new Color("#fffdf8"), new Color("#201b15")),
  text: Color.dynamic(new Color("#291f17"), new Color("#f4eee3")),
  muted: Color.dynamic(new Color("#726757"), new Color("#b0a696")),
  accent: Color.dynamic(new Color("#185d45"), new Color("#a0d5bd")),
  soft: Color.dynamic(new Color("#e6f1e9"), new Color("#112d21")),
  gold: Color.dynamic(new Color("#6c4800"), new Color("#e3c28e")),
  line: Color.dynamic(new Color("#f4eee3"), new Color("#2a241d")),
};

async function load() {
  const fm = FileManager.local();
  const cache = fm.joinPath(fm.cacheDirectory(), "rafiq-widget.json");
  try {
    const req = new Request(URL);
    req.timeoutInterval = 15;
    const data = await req.loadJSON();
    if (!data || !data.lines) throw new Error("bad");
    fm.writeString(cache, JSON.stringify(data));
    return data;
  } catch (e) {
    // Offline: show the last copy rather than an empty widget.
    if (fm.fileExists(cache)) return JSON.parse(fm.readString(cache));
    return null;
  }
}

function rtlText(stack, s, font, color) {
  const row = stack.addStack();
  row.layoutHorizontally();
  row.addSpacer();
  const t = row.addText(s);
  t.font = font;
  t.textColor = color;
  t.rightAlignText();
  t.lineLimit = 1;
  t.minimumScaleFactor = 0.7;
  return t;
}

function minutesTo(iso) {
  return Math.max(0, Math.round((new Date(iso) - new Date()) / 60000));
}
function untilText(iso) {
  const m = minutesTo(iso);
  const ar = (n) => String(n).replace(/\d/g, (d) => "٠١٢٣٤٥٦٧٨٩"[d]);
  if (m < 60) return "بعد " + (m === 1 ? "دقيقة واحدة" : m === 2 ? "دقيقتين" : ar(m) + (m >= 3 && m <= 10 ? " دقائق" : " دقيقة"));
  return "بعد " + ar(Math.floor(m / 60)) + " س و" + ar(m % 60) + " د";
}

function header(w, d) {
  if (d.next) {
    rtlText(w, d.next.name + " " + untilText(d.next.at), Font.boldSystemFont(17), C.text);
    rtlText(w, d.next.time + " · " + d.place, Font.systemFont(12), C.accent);
  } else {
    rtlText(w, d.date, Font.boldSystemFont(15), C.text);
  }
}

function prayersRow(w, d) {
  const row = w.addStack();
  row.layoutHorizontally();
  row.spacing = 3;
  // Right to left: Fajr on the right.
  [...d.prayers].reverse().forEach((p) => {
    const isNext = d.next && p.key === d.next.key && !p.past;
    const cell = row.addStack();
    cell.layoutVertically();
    cell.setPadding(5, 2, 5, 2);
    cell.cornerRadius = 9;
    if (isNext) cell.backgroundColor = C.soft;
    const a = cell.addStack(); a.addSpacer();
    const n = a.addText(p.name); n.font = Font.systemFont(10); n.textColor = isNext ? C.accent : C.muted; a.addSpacer();
    const b = cell.addStack(); b.addSpacer();
    const t = b.addText(p.time.replace(/ [صم]$/, "")); t.font = Font.semiboldSystemFont(12); t.textColor = isNext ? C.accent : (p.past ? C.muted : C.text); t.minimumScaleFactor = 0.7; b.addSpacer();
  });
}

function line(w, l) {
  const row = w.addStack();
  row.layoutHorizontally();
  row.centerAlignContent();
  const mark = row.addText(l.done ? "✓" : "○");
  mark.font = Font.boldSystemFont(14);
  mark.textColor = l.done ? C.accent : C.muted;
  row.addSpacer();
  const col = row.addStack();
  col.layoutVertically();
  rtlText(col, l.title, Font.semiboldSystemFont(14), l.done ? C.muted : C.text);
  rtlText(col, l.sub, Font.systemFont(11), l.active && !l.done ? C.accent : C.muted);
  row.url = l.url;
}

function small(w, d, kind) {
  const pick = (k) => d.lines.find((l) => l.key === k);
  if (kind === "prayer" || !kind) {
    rtlText(w, "الصلاة القادمة", Font.systemFont(11), C.gold);
    w.addSpacer(4);
    header(w, d);
    w.url = d.prayerUrl;
    return;
  }
  let l = null, title = "";
  if (kind === "wird") { l = pick("quran") || pick("ayah"); title = "ورد اليوم"; }
  if (kind === "hifz") { l = pick("hifz"); title = "حفظ اليوم"; }
  if (kind === "adhkar") { const h = new Date().getHours(); l = pick(h >= 15 ? "evening" : "morning"); title = "الأذكار"; }
  rtlText(w, title, Font.systemFont(11), C.gold);
  w.addSpacer(4);
  if (kind === "wird" && d.reading) {
    rtlText(w, d.reading.title, Font.boldSystemFont(16), C.text);
    rtlText(w, d.reading.sub, Font.systemFont(11), C.muted);
    w.url = d.reading.href;
  } else if (l) {
    rtlText(w, l.title, Font.boldSystemFont(17), C.text);
    const s = rtlText(w, l.sub, Font.systemFont(11), C.muted); s.lineLimit = 2;
    w.url = l.url;
  }
  w.addSpacer();
  if (l) rtlText(w, l.done ? "✓ تمّ" : "لم يتمّ بعد", Font.semiboldSystemFont(12), l.done ? C.accent : C.muted);
}

async function build() {
  const d = await load();
  const w = new ListWidget();
  w.backgroundColor = C.bg;
  w.setPadding(14, 14, 14, 14);
  w.refreshAfterDate = new Date(Date.now() + 15 * 60 * 1000);
  if (!d) {
    rtlText(w, "تعذّر التحميل", Font.boldSystemFont(15), C.text);
    rtlText(w, "تأكدي من الإنترنت", Font.systemFont(12), C.muted);
    return w;
  }
  w.url = d.app;
  const family = config.widgetFamily || "medium";
  const kind = (args.widgetParameter || "").trim().toLowerCase();
  if (family === "small" || family === "accessoryRectangular") {
    small(w, d, kind);
  } else if (family === "large") {
    header(w, d);
    w.addSpacer(8);
    prayersRow(w, d);
    w.addSpacer(10);
    rtlText(w, "أعمال اليوم", Font.boldSystemFont(14), C.gold);
    w.addSpacer(4);
    d.lines.slice(0, 5).forEach((l) => { line(w, l); w.addSpacer(6); });
  } else {
    header(w, d);
    w.addSpacer(8);
    prayersRow(w, d);
    w.addSpacer();
    rtlText(w, d.date, Font.systemFont(11), C.muted);
  }
  return w;
}

const widget = await build();
if (config.runsInWidget) Script.setWidget(widget);
else await widget.presentMedium();
Script.complete();
