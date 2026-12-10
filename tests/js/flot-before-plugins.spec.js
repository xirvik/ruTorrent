import { readFileSync } from "fs";

describe("index.html script order", () => {
  it("loads jquery.flot.js before webui.js, so plugins can use $.plot while they load", () => {
    // cpuload creates its meter with $.plot() and explorer's xs3 extension
    // registers jquery.flot.pie into $.plot.plugins, both while getplugins.php
    // runs - before the first torrent list has been drawn.
    const doc = new DOMParser().parseFromString(readFileSync("../index.html", "utf-8"), "text/html");
    const srcs = [...doc.querySelectorAll("script[src]")].map((s) => s.getAttribute("src").split("?")[0]);
    const flot = srcs.indexOf("./js/jquery.flot.js");
    expect(flot).toBeGreaterThan(srcs.indexOf("./js/jquery.js"));
    expect(flot).toBeLessThan(srcs.indexOf("./js/webui.js"));
  });

  it("loads bootstrap.bundle.min.js from the page, not only once the desktop list is shown", () => {
    // The mobile plugin replaces the desktop UI (theWebUI.show() never runs)
    // and relies on Bootstrap's data API: data-bs-dismiss on its toasts,
    // data-bs-toggle="collapse" on its tracker list.
    const doc = new DOMParser().parseFromString(readFileSync("../index.html", "utf-8"), "text/html");
    const srcs = [...doc.querySelectorAll("script[src]")].map((s) => s.getAttribute("src").split("?")[0]);
    expect(srcs).toContain("./js/bootstrap.bundle.min.js");
  });
});
