let bloomTranslations = {};
let bloomTextSources = {};
function bloomT(key, values = {}) {
    return Object.entries(values).reduce(
        (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
        bloomTranslations[key] || key,
    );
}
function bloomLocale() {
    return (
        document.getElementById("bloom-game-component")?.dataset.locale || "en"
    );
}
function translateBloomText(value) {
    const source = String(value);
    if (!source.trim()) return source;
    let translated = source;
    for (const [key, english] of Object.entries(bloomTextSources).sort(
        (a, b) => b[1].length - a[1].length,
    )) {
        if (english.length < 4) continue;
        const escaped = english.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const phrase = new RegExp(escaped, "gu");
        translated = translated.replace(phrase, bloomT(key));
    }
    return translated;
}
function localizeBloomNode(node) {
    if (node.nodeType === Node.TEXT_NODE) {
        if (
            node.parentElement?.closest(
                ".lb-player-name, #profile-account-name",
            )
        )
            return;
        const translated = translateBloomText(node.nodeValue || "");
        if (translated !== node.nodeValue) node.nodeValue = translated;
        return;
    }
    if (
        node.nodeType !== Node.ELEMENT_NODE ||
        ["SCRIPT", "STYLE"].includes(node.tagName) ||
        node.closest(".lb-player-name, #profile-account-name")
    )
        return;
    for (const attribute of ["title", "placeholder", "aria-label"]) {
        if (node.hasAttribute(attribute)) {
            const value = node.getAttribute(attribute);
            const translated = translateBloomText(value);
            if (translated !== value) node.setAttribute(attribute, translated);
        }
    }
    for (const child of node.childNodes) localizeBloomNode(child);
}
function loadBloomTranslations(root) {
    try {
        const translations = JSON.parse(root.dataset.bloomTranslations || "{}");
        bloomTranslations = translations.keys || {};
        bloomTextSources = translations.text || {};
    } catch {
        bloomTranslations = {};
        bloomTextSources = {};
    }
    const labels = {
        "sell-no-btn": "no",
        "lb-tap-hint": "tap_crate",
        "lb-close-btn": "take",
        "lb-list-title": "leaderboard",
        "lb-last-updated": "loading",
        "lb-tab-season": "season",
        "lb-tab-global": "global",
        "profile-tab-btn-main": "profile",
        "profile-tab-btn-fav": "favorites",
        "sell-yes-btn": "yes",
        "inventory-panel-title": "inventory",
    };
    for (const [id, key] of Object.entries(labels)) {
        const element = document.getElementById(id);
        if (element) element.textContent = bloomT(key);
    }
    const groups = [
        ["#main-content > div:nth-child(2) .section-label", "tools"],
        ["#shop-arrow-btn .side-btn-label", "shop"],
        ["#shop-panel .panel-title", "shop"],
        ["#btn-water .tool-label", "water_can"],
        ["#btn-shovel .tool-label", "shovel"],
    ];
    for (const [selector, key] of groups) {
        const element = document.querySelector(selector);
        if (element) element.textContent = bloomT(key);
    }
    localizeBloomNode(root);
    const observer = new MutationObserver((records) =>
        records.forEach((record) => {
            if (record.type === "characterData")
                localizeBloomNode(record.target);
            else if (record.type === "attributes")
                localizeBloomNode(record.target);
            else record.addedNodes.forEach(localizeBloomNode);
        }),
    );
    observer.observe(root, {
        childList: true,
        characterData: true,
        attributes: true,
        subtree: true,
        attributeFilter: ["title", "placeholder", "aria-label"],
    });
}

