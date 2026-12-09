<style>
    :root{--ink:#0e1c17;--muted:#5a6a63;--line:#d9e2dd;--green:#0f6b4b;--soft:#eef5f1;}
    *{box-sizing:border-box;}
    body{margin:0;font-family:"Segoe UI",Arial,sans-serif;color:var(--ink);background:#eef2f0;font-size:13px;line-height:1.45;}

    .toolbar{position:sticky;top:0;z-index:5;display:flex;gap:8px;justify-content:center;padding:10px;background:#fff;border-bottom:1px solid var(--line);}
    .toolbar button{font:inherit;font-weight:700;font-size:13px;padding:8px 18px;border-radius:999px;border:1px solid var(--green);background:var(--green);color:#fff;cursor:pointer;}
    .toolbar button.ghost{background:#fff;color:var(--green);}

    .sheet{max-width:820px;margin:18px auto;background:#fff;border:1px solid var(--line);padding:28px 34px;}
    .sheet.wide{max-width:1120px;}

    .doc-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding-bottom:14px;border-bottom:2px solid var(--green);margin-bottom:6px;}
    .org{font-size:12px;font-weight:700;color:var(--green);letter-spacing:.04em;text-transform:uppercase;}
    .doc-title{font-size:22px;font-weight:800;margin-top:2px;}
    .ref{text-align:right;font-size:12px;color:var(--muted);}
    .ref strong{display:block;font-size:16px;color:var(--ink);}
    .badge{display:inline-block;margin-top:4px;font-size:11px;font-weight:700;padding:3px 10px;border-radius:999px;background:var(--soft);color:var(--green);border:1px solid #cfe3d8;}

    .section{margin-top:16px;break-inside:avoid;}
    .section h2{margin:0 0 4px;font-size:12px;font-weight:800;color:var(--green);text-transform:uppercase;letter-spacing:.05em;}
    table.kv{width:100%;border-collapse:collapse;}
    table.kv th{width:34%;text-align:left;font-weight:600;color:var(--muted);padding:6px 10px 6px 0;border-bottom:1px solid var(--line);vertical-align:top;}
    table.kv td{font-weight:700;padding:6px 0;border-bottom:1px solid var(--line);white-space:pre-line;word-break:break-word;}
    table.kv tr:last-child th,table.kv tr:last-child td{border-bottom:none;}

    table.grid{width:100%;border-collapse:collapse;}
    table.grid th{text-align:left;font-size:11px;color:var(--muted);font-weight:700;padding:7px 8px;border-bottom:2px solid var(--line);white-space:nowrap;}
    table.grid td{padding:7px 8px;border-bottom:1px solid var(--line);vertical-align:top;font-size:12px;}
    table.grid thead{display:table-header-group;}
    table.grid tr{break-inside:avoid;}
    .sub{color:var(--muted);font-size:11px;}

    .chips{display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 14px;}
    .chip{font-size:11.5px;font-weight:700;padding:4px 10px;border-radius:999px;background:var(--soft);border:1px solid #cfe3d8;}

    .meta{display:flex;flex-wrap:wrap;gap:6px 24px;font-size:12px;color:var(--muted);margin-top:8px;}
    .meta strong{color:var(--ink);}

    .signatures{display:flex;gap:28px;margin-top:46px;break-inside:avoid;}
    .signatures div{flex:1;border-top:1px solid var(--ink);padding-top:4px;font-size:11.5px;color:var(--muted);text-align:center;}

    .foot{margin-top:22px;padding-top:8px;border-top:1px solid var(--line);font-size:11px;color:var(--muted);display:flex;justify-content:space-between;gap:12px;}

    @media print{
        body{background:#fff;}
        .toolbar{display:none;}
        .sheet{margin:0;border:none;max-width:none;padding:0;}
    }
</style>