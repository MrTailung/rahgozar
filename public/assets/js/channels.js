document.addEventListener("DOMContentLoaded", () => {
    const $ = id => document.getElementById(id);
    const box = $("ch-box"), form = $("ch-form"), error = $("ch-error"), list = document.querySelector(".ch-list");
    const search = document.querySelector(".tgme_header_search input");

    const post = data => fetch("api/channels.php", { method: "POST", body: new URLSearchParams(data) })
        .then(r => r.json().catch(() => ({})))
        .then(j => { if (!j.ok) throw new Error(j.error || T.failed); return j; });
    const reason = x => x instanceof TypeError ? T.neterr : x.message;

    const add_row = j => {
        const empty = list.querySelector(".menu_empty");
        if (empty) empty.remove();
        const template = document.createElement("template");
        template.innerHTML = j.html.trim();
        const row = template.content.firstElementChild;
        list.append(row);
        rg_added(row);
        search.dispatchEvent(new Event("input"));
        return update_item(j.name, true).then(() => row.scrollIntoView({ block: "nearest" }));
    };

    const remove_row = name => {
        const row = list.querySelector('.menu_channel_wrapper[chid="' + name + '"]');
        if (current === name) close_channel();
        if (row) row.remove();
        if (!list.querySelector(".menu_channel_wrapper")){
            const empty = document.createElement("div"), text = document.createElement("p");
            empty.className = "menu_empty";
            text.dataset.t = "empty";
            text.textContent = T.empty;
            empty.append(text);
            list.append(empty);
        }
    };

    $("ch-open").onclick = () => { error.textContent = ""; form.reset(); box.hidden = false; form.elements.name.focus(); };
    $("ch-cancel").onclick = () => { box.hidden = true; };
    form.onsubmit = e => {
        e.preventDefault();
        error.textContent = "";
        post({ action: "add", name: form.elements.name.value })
            .then(j => { box.hidden = true; return add_row(j); })
            .catch(x => { error.textContent = reason(x); });
    };
    list.addEventListener("click", e => {
        const button = e.target.closest(".ch-del[data-name]");
        if (!button) return;
        e.stopPropagation();
        const name = button.dataset.name;
        if (confirm(T.confirm.replace("{n}", name))) post({ action: "delete", name }).then(() => remove_row(name)).catch(x => alert(reason(x)));
    });
});
