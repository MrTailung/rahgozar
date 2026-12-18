const RG = {
    read(k, d){ try { return JSON.parse(localStorage.getItem(k)) || d; } catch(e){ return d; } },
    write(k, v){ try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch(e){ alert(T.nosave); return false; } },
    el(tag, cls, text){ const n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; },
    manual(){ return document.cookie.includes("rahgozar_media=manual"); },
    url(node){
        const v = node.style.getPropertyValue("--media") || node.style.backgroundImage;
        return v.trim().replace(/^url\(\s*['"]?|['"]?\s*\)$/g, "");
    },
    ratio(node){
        const w = node.offsetWidth, h = node.offsetHeight;
        if (w > 24 && h > 24) return w / h;
        const inner = node.querySelector('[style*="padding-top"]');
        const pad = inner && /padding-top:\s*([\d.]+)%/.exec(inner.getAttribute("style"));
        if (pad && +pad[1] > 0) return 100 / +pad[1];
        const style = node.getAttribute("style") || "";
        const sw = /(?:^|;)\s*width:\s*([\d.]+)px/.exec(style), sh = /(?:^|;)\s*height:\s*([\d.]+)px/.exec(style);
        return sw && sh && +sh[1] > 0 ? +sw[1] / +sh[1] : 0;
    },
    image(src, cls, ratio){
        const box = RG.el("button", cls), img = RG.el("img");
        box.type = "button";
        box.classList.add("rg-loading");
        if (ratio > 0) box.style.aspectRatio = Math.min(Math.max(ratio, 0.4), 3).toFixed(4);
        img.decoding = "async";
        img.onload = () => {
            box.classList.remove("rg-loading", "rg-wait");
            box.classList.add("rg-loaded");
            if (box.parentNode && box.parentNode.classList.contains("rg-one") && img.naturalHeight){
                box.style.aspectRatio = img.naturalWidth + " / " + img.naturalHeight;
            }
        };
        img.onerror = () => {
            box.classList.remove("rg-loading");
            box.classList.add("rg-failed");
        };
        if (RG.manual()){
            img.dataset.src = src;
            box.classList.add("rg-wait");
        } else {
            img.src = src;
        }
        box.append(img);
        return box;
    }
};

function rg_decorate(root){
    const saved = RG.read("rg_saved", {});
    root.querySelectorAll(".tgme_widget_message_wrap:not([data-rg])").forEach(wrap => {
        wrap.dataset.rg = "1";
        const bubble = wrap.querySelector(".tgme_widget_message_bubble");
        const message = wrap.querySelector("[data-post]");
        if (!bubble) return;

        const sticker = wrap.querySelector(".tgme_widget_message_sticker_wrap");
        if (sticker){
            bubble.classList.add("rg-sticker");
            const art = sticker.querySelector("[data-webp]");
            if (art){
                const box = RG.image(art.dataset.webp, "rg-art", 1);
                sticker.replaceChildren(box);
            }
        }

        const photos = [...wrap.querySelectorAll(".tgme_widget_message_photo_wrap")];
        const grouped = wrap.querySelector(".tgme_widget_message_grouped_wrap");
        if (photos.length){
            const gallery = RG.el("div", "rg-gallery");
            (grouped || photos[0]).before(gallery);
            const sizes = photos.map(p => RG.ratio(p));
            photos.forEach((p, i) => { const src = RG.url(p); if (src) gallery.append(RG.image(src, "rg-photo", sizes[i])); p.remove(); });
            if (grouped){
                grouped.querySelectorAll(".tgme_widget_message_video_player").forEach(v => { v.removeAttribute("style"); gallery.append(v); });
                grouped.remove();
            }
            gallery.classList.toggle("rg-one", gallery.children.length === 1);
        }

        wrap.querySelectorAll(".link_preview_image, .link_preview_right_image, .link_preview_video_thumb").forEach(thumb => {
            const src = RG.url(thumb);
            if (!src) return;
            const box = RG.image(src, "rg-photo rg-preview", RG.ratio(thumb));
            thumb.closest("a")?.prepend(box);
            if (box.isConnected) thumb.remove();
        });

        wrap.querySelectorAll("a.tgme_widget_message_video_player, a.tgme_widget_message_roundvideo_player, a.tgme_widget_message_sticker_wrap").forEach(a => a.removeAttribute("href"));

        if (message){
            const star = RG.el("button", "rg-star", "★");
            star.type = "button";
            star.title = T.favorite;
            star.classList.toggle("on", !!saved[message.dataset.post]);
            bubble.append(star);
        }
    });
}

function rg_show_saved(){
    reset_view();
    current = "";
    const main = document.querySelector(".main_block");
    const list = Object.values(RG.read("rg_saved", {})).sort((a, b) => a.at - b.at);
    const head = RG.el("header", "tgme_header"), title = RG.el("div", "menu_channel_header");
    title.append(RG.el("b", "", "★ " + T.saved + " (" + list.length + ")"));
    head.append(title);
    document.getElementById("chead").append(head);
    main.innerHTML = list.length ? list.map(i => i.html).join("") : "";
    if (!list.length) main.append(RG.el("div", "load-error", T.nosaved));
    main.scrollTop = main.scrollHeight;
    document.querySelector(".menu_block").classList.add("menu_block_hide");
    document.querySelectorAll(".menu_channel_selected").forEach(e => e.classList.remove("menu_channel_selected"));
    document.body.classList.add("has-channel", "in-saved");
}

document.addEventListener("DOMContentLoaded", () => {
    const main = document.querySelector(".main_block");
    const view = RG.el("div", "rg-view"), big = RG.el("img"), close = RG.el("button", "rg-x", "✕");
    const prev = RG.el("button", "rg-prev", "‹"), next = RG.el("button", "rg-next", "›");
    let set = [], at = 0;
    const show = i => { at = (i + set.length) % set.length; big.src = set[at].src; prev.hidden = next.hidden = set.length < 2; };
    view.hidden = true;
    view.append(big, close, prev, next);
    document.body.append(view);
    view.onclick = e => {
        if (e.target === prev) show(at - 1);
        else if (e.target === next) show(at + 1);
        else if (e.target !== big) view.hidden = true;
    };
    window.addEventListener("keydown", e => {
        if (view.hidden) return;
        e.stopImmediatePropagation();
        if (e.key === "Escape") view.hidden = true;
        if (e.key === "ArrowLeft") show(at - 1);
        if (e.key === "ArrowRight") show(at + 1);
    }, true);

    main.addEventListener("click", e => {
        const star = e.target.closest(".rg-star");
        const box = e.target.closest(".rg-photo, .rg-art");
        if (star){
            const wrap = star.closest(".tgme_widget_message_wrap"), key = wrap.querySelector("[data-post]").dataset.post;
            const saved = RG.read("rg_saved", {});
            const adding = !saved[key];
            star.classList.toggle("on", adding);
            if (adding) saved[key] = { html: wrap.outerHTML, at: Date.now() }; else delete saved[key];
            if (!RG.write("rg_saved", saved)) star.classList.toggle("on", !adding);
            else if (!adding && document.body.classList.contains("in-saved")) rg_show_saved();
        } else if (box){
            e.preventDefault();
            const img = box.querySelector("img");
            if (img.dataset.src){
                box.classList.add("rg-loading");
                img.src = img.dataset.src;
                delete img.dataset.src;
                return;
            }
            if (!box.classList.contains("rg-photo")) return;
            set = [...box.closest(".tgme_widget_message_wrap").querySelectorAll(".rg-photo img[src]")];
            view.hidden = false;
            show(set.indexOf(img));
        }
    });

    const tools = document.querySelector(".tools"), saved = RG.el("button", "px-open", "★ " + T.saved);
    saved.type = "button";
    saved.onclick = rg_show_saved;
    tools.append(saved);

    const list = document.querySelector(".ch-list"), chips = RG.el("div", "rg-chips");
    const dialog = RG.el("div", "ch-box"), form = RG.el("form");
    let active = "";
    dialog.hidden = true;
    dialog.append(form);
    document.body.append(dialog);
    list.before(chips);

    const folders = () => RG.read("rg_folders", {});
    const paint = () => {
        const all = folders();
        if (!all[active]) active = "";
        chips.replaceChildren();
        ["", ...Object.keys(all)].forEach(name => {
            const chip = RG.el("button", name === active ? "on" : "", name || T.all);
            chip.type = "button";
            chip.onclick = () => { active = name; paint(); };
            chips.append(chip);
        });
        if (active){
            const drop = RG.el("button", "", "🗑");
            drop.type = "button";
            drop.title = T.delfolder;
            drop.onclick = () => {
                if (!confirm(T.delfolder + ": " + active + "?")) return;
                delete all[active];
                RG.write("rg_folders", all);
                paint();
            };
            chips.append(drop);
        }
        list.querySelectorAll(".menu_channel_wrapper").forEach(row => {
            row.classList.toggle("rg-off", !!active && !(all[active] || []).includes(row.getAttribute("chid")));
        });
    };

    const assign = chid => {
        const all = folders();
        form.replaceChildren(RG.el("div", "", T.folders + " · @" + chid));
        Object.keys(all).forEach(name => {
            const label = RG.el("label", "", name), check = RG.el("input");
            check.type = "checkbox";
            check.checked = all[name].includes(chid);
            check.onchange = () => {
                all[name] = all[name].filter(c => c !== chid).concat(check.checked ? chid : []);
                RG.write("rg_folders", all);
                paint();
            };
            label.append(check);
            form.append(label);
        });
        const input = RG.el("input"), add = RG.el("button", "", T.add), done = RG.el("button", "", T.back);
        input.placeholder = T.newfolder;
        input.maxLength = 30;
        input.dir = "auto";
        done.type = "button";
        done.onclick = () => { dialog.hidden = true; };
        form.onsubmit = e => {
            e.preventDefault();
            const name = input.value.trim();
            if (!name || name === "__proto__") return;
            all[name] = [...new Set([...(Object.hasOwn(all, name) ? all[name] : []), chid])];
            RG.write("rg_folders", all);
            paint();
            assign(chid);
        };
        form.append(input, add, done);
        dialog.hidden = false;
    };

    const decorate = row => {
        if (row.querySelector(".rg-folder")) return;
        const button = RG.el("button", "ch-del rg-folder", "🗂");
        button.type = "button";
        button.title = T.folders;
        button.onclick = e => { e.stopPropagation(); assign(row.getAttribute("chid")); };
        row.querySelector(".ch-del").before(button);
    };
    list.querySelectorAll(".menu_channel_wrapper").forEach(decorate);
    window.rg_added = row => { decorate(row); active = ""; paint(); };
    window.rg_relabel = () => {
        saved.textContent = "★ " + T.saved;
        list.querySelectorAll(".rg-folder").forEach(b => { b.title = T.folders; });
        paint();
    };
    paint();
});
