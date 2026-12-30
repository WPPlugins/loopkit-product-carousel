/**
 * Swiper's Grid module, in a chunk of its own.
 *
 * Swiper 11 only exports the `swiper/modules` barrel, so dynamically importing
 * a named export from it would pull every module into the chunk. A file whose
 * single static import is the one module lets webpack tree-shake normally, and
 * the chunk then holds only what the layout asked for.
 *
 * @since 1.5.0
 */

import { Grid } from 'swiper/modules';

export default Grid;
