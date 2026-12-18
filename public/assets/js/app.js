document.addEventListener("DOMContentLoaded",()=>{
    document.querySelector(".ch-list").addEventListener("click", e => {
        if (e.target.closest("button")) return;
        const element = e.target.closest(".menu_channel_wrapper");
        if (element) open_channel(element.getAttribute("chid"));
    });
    const search = document.querySelector(".tgme_header_search input");
    search.addEventListener("input",()=>{
        const q = search.value.trim().toLowerCase();
        document.querySelectorAll(".menu_channel_wrapper").forEach(element => {
            const match = !q || element.getAttribute("chid").includes(q) || element.querySelector(".menu_channel_info p").textContent.toLowerCase().includes(q);
            element.style.display = match ? "" : "none";
        });
    });
    document.querySelector(".main_block").addEventListener("click", load_media, true);
});

let request = 0;
function skeleton(){
    return '<div class="loader" role="status" aria-label="'+T.loading+'">' + '<div class="skeleton"><i></i><i></i><i></i></div>'.repeat(4) + '<div class="spinner"></div></div>';
}
function load_more(next,chid,obj) {
    const main = document.querySelector(".main_block");
    const id = request;
    const bar = document.querySelector(".page_progress_bar");
    if (next == 0) main.innerHTML = skeleton();
    else if (obj.classList.contains("is-loading")) return;
    else obj.classList.add("is-loading");
    bar.style.display = "block";
    fetch("proxy.php?next="+next+"&chid="+encodeURIComponent(chid))
        .then(r => { if (!r.ok) throw new Error(); return r.text(); })
        .then(html => {
            if (id !== request) return;
            const height = main.scrollHeight;
            if (next == 0){
                main.innerHTML = html;
                rg_decorate(main);
                const head = main.querySelector("header.tgme_header");
                if (head){
                    head.insertAdjacentHTML("beforeend", head_actions());
                    document.getElementById("chead").replaceChildren(head);
                }
                main.scrollTop = main.scrollHeight;
                update_item(chid);
            } else {
                obj.parentNode.remove();
                main.insertAdjacentHTML("afterbegin", html);
                rg_decorate(main);
                main.scrollTop = main.scrollHeight - height;
            }
        })
        .catch(() => {
            if (id !== request) return;
            if (next != 0){ obj.classList.remove("is-loading"); return; }
            main.innerHTML = '<div class="load-error"><p>'+T.failed+'</p><button type="button">'+T.retry+'</button></div>';
            main.querySelector("button").onclick = () => open_channel(chid);
        })
        .finally(() => { if (id === request) bar.style.display = "none"; });
}
function update_item(chid, refresh){
    const element = document.querySelector('.menu_channel_wrapper[chid="'+chid+'"]');
    if (!element) return Promise.resolve();
    const text = value => new DOMParser().parseFromString(value, "text/html").body.textContent;
    if (refresh) element.classList.add("is-loading");
    return fetch("proxy.php?info="+encodeURIComponent(chid)+(refresh ? "&refresh=1" : "")).then(r => {
        if (!r.ok) throw new Error();
        return r.json();
    }).then(data => {
        if (data.name) element.querySelector(".menu_channel_info p").textContent = text(data.name);
        if (data.desc !== undefined){
            const desc = element.querySelector(".menu_channel_info span");
            desc.removeAttribute("data-t");
            desc.textContent = text(data.desc);
        }
        element.classList.toggle("is-verified", !!data.verified);
        if (data.avatar){
            const box = element.querySelector(".menu_channel_avatar");
            const img = box.querySelector("img") || box.appendChild(new Image());
            img.src = data.avatar;
        }
        const stats = element.querySelector(".menu_channel_stats");
        stats.textContent = "";
        if (data.unread && !element.classList.contains("menu_channel_selected")){
            stats.appendChild(document.createElement("span")).textContent = data.unread;
        }
        if (data.date){
            element.dataset.date = data.date;
            const list = element.parentNode;
            const after = [...list.children].find(item => item !== element && Number(item.dataset.date) < data.date);
            if (after) list.insertBefore(element, after);
        }
    }).catch(() => {
        if (refresh){
            const desc = element.querySelector(".menu_channel_info span");
            desc.removeAttribute("data-t");
            desc.textContent = T.neterr;
        }
    }).finally(() => element.classList.remove("is-loading"));
}
async function load_all(){
    if (document.documentElement.dataset.loadall !== "on") return;
    for (const element of [...document.querySelectorAll(".menu_channel_wrapper")]){
        await update_item(element.getAttribute("chid"), true);
    }
}
document.addEventListener("DOMContentLoaded", load_all);
function apply_words(){
    document.documentElement.lang = T.code;
    document.title = T.title;
    document.querySelectorAll("[data-t]").forEach(n => { n.textContent = T[n.dataset.t]; });
    document.querySelectorAll("[data-t-ph]").forEach(n => { n.placeholder = T[n.dataset.tPh]; });
    document.querySelectorAll("[data-t-aria]").forEach(n => { n.setAttribute("aria-label", T[n.dataset.tAria]); });
    document.querySelectorAll("#px-back").forEach(n => { n.textContent = T.code === "en" ? "←" : "→"; });
    if (window.rg_relabel) rg_relabel();
}
function load_media(e){
    const video = e.target.closest(".tgme_widget_message_video_player, .tgme_widget_message_roundvideo_player");
    const clip = video && video.querySelector("video[data-src]");
    if (clip){
        e.preventDefault();
        video.classList.add("is-loading");
        clip.addEventListener("loadeddata", () => video.classList.remove("is-loading"), { once: true });
        clip.addEventListener("error", () => video.classList.remove("is-loading"), { once: true });
        clip.src = clip.dataset.src;
        clip.removeAttribute("data-src");
        clip.controls = true;
        clip.play().catch(() => {});
        video.querySelectorAll('[style*="--media"]').forEach(n => n.style.removeProperty("--media"));
        return;
    }
    const node = e.target.closest('[style*="--media"]');
    if (!node || node.classList.contains("media-loaded")) return;
    e.preventDefault();
    if (node.classList.contains("is-loading")) return;
    const url = node.style.getPropertyValue("--media").trim().replace(/^url\(\s*['"]?|['"]?\s*\)$/g, "");
    node.classList.add("is-loading");
    const img = new Image();
    img.onload = () => {
        node.style.backgroundImage = 'url("'+url+'")';
        node.classList.remove("is-loading");
        node.classList.add("media-loaded");
    };
    img.onerror = () => node.classList.remove("is-loading");
    img.src = url;
}

let current = "";
function head_actions(){
    return '<div class="head-actions">'
        + '<button type="button" data-act="search" aria-label="'+T.searchmsg+'"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4.5 4.5"/></svg></button>'
        + '<button type="button" data-act="menu" aria-label="'+T.menu+'"><svg viewBox="0 0 24 24"><path d="M12 5h.01M12 12h.01M12 19h.01" stroke-width="3"/></svg></button>'
        + '</div>';
}
function reset_view(){
    request++;
    document.body.classList.remove("has-channel", "in-saved");
    document.getElementById("chead").replaceChildren();
    document.querySelector(".main_block").innerHTML = "";
    document.getElementById("menu-pop").hidden = true;
    const box = document.getElementById("msg-search");
    box.hidden = true;
    box.querySelector("input").value = "";
}
function open_channel(chid){
    reset_view();
    current = chid;
    document.querySelectorAll(".menu_channel_wrapper").forEach(e => {
        const active = e.getAttribute("chid") === chid;
        e.classList.toggle("menu_channel_selected", active);
        if (active) e.querySelector(".menu_channel_stats").textContent = "";
    });
    document.getElementById("cfoot").href = "https://t.me/" + encodeURIComponent(chid);
    document.querySelector(".menu_block").classList.add("menu_block_hide");
    document.body.classList.add("has-channel");
    load_more(0,chid,null);
}
function close_channel(){
    reset_view();
    document.querySelector(".menu_block").classList.remove("menu_block_hide");
    document.querySelectorAll(".menu_channel_selected").forEach(e=>e.classList.remove("menu_channel_selected"));
}

document.addEventListener("DOMContentLoaded",()=>{
    const $ = id => document.getElementById(id);
    const search = $("msg-search"), input = search.querySelector("input"), pop = $("menu-pop");
    const filter = () => {
        const q = input.value.trim().toLowerCase();
        document.querySelectorAll(".main_block .tgme_widget_message_wrap").forEach(m => {
            m.style.display = !q || m.textContent.toLowerCase().includes(q) ? "" : "none";
        });
    };
    input.addEventListener("input", filter);
    $("chead").addEventListener("click", e => {
        const btn = e.target.closest("button");
        if (btn && btn.dataset.act === "search"){
            search.hidden = !search.hidden;
            if (search.hidden){ input.value = ""; filter(); } else input.focus();
        } else if (btn && btn.dataset.act === "menu"){
            e.stopPropagation();
            pop.hidden = !pop.hidden;
        } else if (window.matchMedia("(max-width:720px)").matches){
            close_channel();
        }
    });
    document.addEventListener("click", () => { pop.hidden = true; });
    $("act-refresh").onclick = () => open_channel(current);
    $("act-close").onclick = close_channel;

    const cookie = (k,v) => { document.cookie = k+"="+v+";path=/;max-age=31536000;samesite=lax"; };
    $("st-open").onclick = () => { $("st-box").hidden = false; };
    $("st-close").onclick = () => { $("st-box").hidden = true; };
    $("st-lang").onchange = e => {
        cookie("rahgozar_lang", e.target.value);
        fetch("api/words.php", { cache: "no-store" }).then(r => r.json()).then(words => {
            Object.assign(T, words);
            apply_words();
            if (document.body.classList.contains("in-saved")) rg_show_saved();
            else if (current && document.body.classList.contains("has-channel")) open_channel(current);
        }).catch(() => {});
    };
    $("st-loadall").onchange = e => {
        const on = e.target.checked ? "on" : "off";
        cookie("rahgozar_loadall", on);
        document.documentElement.dataset.loadall = on;
        load_all();
    };
    $("st-media").onchange = e => {
        cookie("rahgozar_media", e.target.checked ? "auto" : "manual");
        if (current && document.body.classList.contains("has-channel")) open_channel(current);
    };
    $("st-theme").onchange = e => { cookie("rahgozar_theme", e.target.value); document.documentElement.dataset.theme = e.target.value; };
});
document.addEventListener("keydown",e=>{ if (e.key === "Escape") close_channel(); });
