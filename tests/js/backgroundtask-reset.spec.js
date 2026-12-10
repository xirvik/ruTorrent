import { BackgroundTask } from "../../js/backgroundtask.js";

// reset() discards the queue it is called on. When a step calls it (and then
// enqueues and runs new work on the same task), the steps that were queued
// after it must not run, and the new work must.
describe("BackgroundTask reset() from inside a step", () => {
  beforeAll(() => {
    window.requestIdleCallback = (cb) =>
      setTimeout(() => cb({ didTimeout: false, timeRemaining: () => 50 }), 0);
    window.cancelIdleCallback = (id) => clearTimeout(id);
  });

  it("stops the old queue and runs the new one", async () => {
    const task = new BackgroundTask();
    const log = [];
    let inner;
    const outer = task
      .enqueueFunc(() => {
        log.push("s1");
        task.reset("inner");
        inner = task
          .enqueueFunc(() => log.push("n1"))
          .forEach(["a", "b"], (x) => log.push("n" + x))
          .run();
      })
      .enqueueFunc(() => log.push("s2"))
      .map([1, 2], (x) => log.push("m" + x))
      .run();
    await expect(outer).rejects.toBe("inner");
    await inner;
    await new Promise((r) => setTimeout(r, 20));
    expect(log).toEqual(["s1", "n1", "na", "nb"]);
  });

  it("stops a batch at the item that called reset()", async () => {
    const task = new BackgroundTask();
    const log = [];
    const outer = task
      .forEach([1, 2, 3], (x) => {
        log.push(x);
        if (x === 2) task.reset("stop");
      })
      .run();
    await expect(outer).rejects.toBe("stop");
    expect(log).toEqual([1, 2]);
  });
});
