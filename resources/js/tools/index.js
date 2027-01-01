// Entry for /tools pages: each [data-tool] box loads only the code for its own tool.
const widgets = {
    convert: () => import('./convert.js'),
    trace: () => import('./trace.js'),
    'svg-dxf': () => import('./svg-dxf.js'),
    'svg-raster': () => import('./svg-raster.js'),
    dpi: () => import('./dpi.js'),
    stencil: () => import('./stencil.js'),
    box: () => import('./box.js'),
    hinge: () => import('./hinge.js'),
    kerf: () => import('./kerf.js'),
    feeds: () => import('./feeds.js'),
    filament: () => import('./filament.js'),
    units: () => import('./units.js'),
    mirror: () => import('./mirror.js'),
    bgremove: () => import('./bgremove.js'),
    mockup: () => import('./mockup.js'),
    stl: () => import('./stl.js'),
    gcode: () => import('./gcode.js'),
    text: () => import('./text.js'),
};

document.querySelectorAll('[data-tool]').forEach(async (root) => {
    const load = widgets[root.dataset.tool];
    if (!load) return;
    try {
        const module = await load();
        module.default(root);
        root.querySelector('[data-loading]')?.remove();
    } catch (error) {
        console.error(error);
        const box = root.querySelector('[data-error]');
        if (box) {
            box.textContent = 'This tool could not start in your browser. Please reload the page, or try an up-to-date Chrome, Edge, Firefox or Safari.';
            box.hidden = false;
        }
    }
});
