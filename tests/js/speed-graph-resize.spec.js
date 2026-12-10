import { readFileSync } from "fs";

// The speed graph is sized from #tdcont by resizeGraph(). Switching to the
// Speed tab only redraws it at its stored size, so resizeGraph() has to keep
// that size current while another tab is shown, or the graph comes up at a
// stale size after a window or splitter resize.
describe("theWebUI.resizeGraph", () => {
  beforeAll(() => {
    window.$ = window.jQuery = require("jquery");
    window.theUILang = {};
    window.dxSTable = function () {};
    window.rSpeedGraph = function () {};
    window.Timer = function () {};
    window.theFormatter = { torrents() {}, files() {}, trackers() {}, peers() {}, plugins() {} };
    window.TYPE_STRING = 0;
    window.TYPE_NUMBER = 3;
    window.TYPE_PROGRESS = 5;
    window.TYPE_PEERS = 6;
    window.TYPE_SEEDS = 7;
    window.ALIGN_RIGHT = 3;
    const code = readFileSync("../js/webui.js", { encoding: "utf-8" }).replace(
      /\n\$\(document\)\.ready\(function\(\)\n\{[\s\S]*?\n\}\);\s*$/,
      ""
    );
    const script = document.createElement("script");
    script.textContent = code;
    document.body.appendChild(script);
    document.body.insertAdjacentHTML("beforeend", '<div id="tdcont"></div>');
  });

  it.each(["lcont", "gcont", "FileList", "Speed"])(
    "resizes the speed graph to #tdcont while the %s tab is active",
    (view) => {
      const resize = jest.fn();
      window.theWebUI.speedGraph = { resize };
      window.theWebUI.activeView = view;
      jest.spyOn(window.$.fn, "width").mockReturnValue(640);
      jest.spyOn(window.$.fn, "height").mockReturnValue(320);
      window.theWebUI.resizeGraph();
      expect(resize).toHaveBeenCalledWith(640, 320);
      jest.restoreAllMocks();
    }
  );
});
