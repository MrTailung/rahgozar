document.addEventListener("DOMContentLoaded", () => {
    const $ = id => document.getElementById(id);
    const screen = $("px"), rows = $("px-list"), auto = $("px-auto"), form = $("px-form"), error = $("px-error");
    let state = { current: "auto", list: [] }, results = {}, pinging = false;

    const post = data => fetch("api/providers.php", { method: "POST", body: new URLSearchParams(data) })
        .then(r => r.json()).then(j => { if (!j.ok) throw new Error(j.error); });
    const label = name => (T.routes || {})[name] || name;
    const el = (tag, cls, text) => {
        const node = document.createElement(tag);
        node.className = cls;
        if (text) node.textContent = text;
        return node;
    };
    const fail = e => { error.textContent = e.message || T.netapp; };
    const load = () => fetch("api/providers.php", { cache: "no-store" }).then(r => r.json()).then(j => { state = j; render(); });
    const select = name => post({ action: "select", name }).then(() => { state.current = name; error.textContent = ""; render(); }).catch(fail);

    function render() {
        auto.checked = state.current === "auto";
        const best = (results.order || []).find(n => state.list.some(p => p.name === n));
        rows.textContent = "";
        state.list.forEach(p => {
            const r = (results.results || {})[p.name];
            const active = state.current === p.name || (auto.checked && best === p.name);
            const row = el("div", "px-row");
            const pick = el("button", "px-pick");
            let status = pinging ? T.checking : T.unchecked, tone = "";
            if (!pinging && r) {
                tone = r.ok ? "ok" : "bad";
                status = r.ok ? (active ? T.connected : T.avail) + T.ping + r.ms + " ms" : T.unavail;
            }
            pick.append(el("b", "", label(p.name)), el("small", tone, status));
            pick.onclick = () => select(p.name);
            const remove = el("button", "px-del", "✕");
            remove.setAttribute("aria-label", T.del + label(p.name));
            remove.onclick = () => post({ action: "delete", name: p.name }).then(load).then(ping).catch(fail);
            row.append(el("i", "px-check", active ? "✓" : ""), pick, remove);
            rows.append(row);
        });
        $("px-restore").hidden = !state.removed;
    }

    function ping() {
        if (pinging) return;
        pinging = true;
        render();
        fetch("api/ping.php", { cache: "no-store" }).then(r => r.json()).then(j => { results = j; }).catch(fail)
            .finally(() => { pinging = false; render(); });
    }

    $("px-open").onclick = () => { screen.hidden = false; load().then(ping).catch(fail); };
    $("px-back").onclick = () => { screen.hidden = true; };
    $("px-ping").onclick = ping;
    $("px-restore").onclick = () => post({ action: "restore" }).then(load).then(ping).catch(fail);
    auto.onchange = () => select(auto.checked || !state.list.length ? "auto" : (results.order || []).find(n => state.list.some(p => p.name === n)) || state.list[0].name);
    $("px-add").onclick = () => { form.hidden = !form.hidden; };
    form.onsubmit = e => {
        e.preventDefault();
        error.textContent = "";
        post({ action: "add", name: form.elements.name.value, url: form.elements.url.value })
            .then(() => { form.reset(); form.hidden = true; return load(); }).then(ping).catch(fail);
    };
});
