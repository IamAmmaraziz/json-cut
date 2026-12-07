import { API_CATALOG, PALETTE_NAMES, PROP_NAMES, POSE_NAMES, ANIMAL_POSES, LIBRARY_VERSION } from '../resources/js/runtime/componentApi.js';

process.stdout.write(JSON.stringify({
    catalog: API_CATALOG,
    functions: API_CATALOG.map((entry) => entry.name),
    palettes: PALETTE_NAMES,
    props: PROP_NAMES,
    poses: POSE_NAMES,
    animal_poses: ANIMAL_POSES,
    library_version: LIBRARY_VERSION,
}));
