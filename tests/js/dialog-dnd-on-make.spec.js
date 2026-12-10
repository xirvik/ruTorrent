import { readFileSync } from "fs";

window.$ = window.jQuery = require("jquery");
window.ResizeObserver = class {
  observe() {}
  unobserve() {}
  disconnect() {}
};
for (const src of ["../lang/en.js", "../js/browser.js", "../js/common.js", "../js/objects.js"]) {
  const el = document.createElement("script");
  el.textContent = readFileSync(src, { encoding: "utf-8" });
  document.head.appendChild(el);
}

describe("theDialogManager.make()", () => {
  beforeEach(() => {
    document.body.innerHTML = '<div id="dialog-container"></div><div id="modalbg"></div>';
  });

  it("attaches the drag handler before the dialog is first shown", () => {
    // Plugins (e.g. _getdir's rDirBrowser) read $("#dlg").data("dnd").options
    // right after the dialog is made, before it has ever been shown.
    window.theDialogManager.make("dlgDndAtMake", "Title", window.$("<div>body</div>"));
    const dnd = window.$("#dlgDndAtMake").data("dnd");
    expect(dnd).toBeDefined();
    expect(dnd.options).toBeDefined();
    dnd.options.onRun = () => {};
  });
});
