import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import { ViteImageOptimizer } from 'vite-plugin-image-optimizer';

// Không dùng 5173 mặc định để tránh trùng với project/Docker khác trên máy.
// Đổi port: PUPPY_DEV_PORT=5190 npm run dev
const DEV_HOST = 'localhost';
const DEV_PORT = Number( process.env.PUPPY_DEV_PORT ) || 5183;
const DEV_URL = `http://${ DEV_HOST }:${ DEV_PORT }`;
const HOT_FILE = path.resolve( import.meta.dirname, 'hot' );

/**
 * Ghi file `hot` khi dev server chạy để PHP biết nạp asset từ dev server,
 * xóa file khi dừng.
 */
function wordpressHotFile() {
	const removeHotFile = () => fs.rmSync( HOT_FILE, { force: true } );

	return {
		name: 'puppy-wordpress-hot-file',
		// Khi build: xóa file `hot` còn sót (ví dụ dev server bị tắt đột ngột),
		// nếu không WordPress sẽ tiếp tục nạp asset từ dev server đã dừng.
		config( _config, { command } ) {
			if ( command === 'build' ) {
				removeHotFile();
			}
		},
		configureServer( server ) {
			server.httpServer?.once( 'listening', () => {
				fs.writeFileSync( HOT_FILE, DEV_URL );
			} );
			[ 'exit', 'SIGINT', 'SIGTERM', 'SIGHUP' ].forEach( ( event ) =>
				process.on( event, () => {
					removeHotFile();
					if ( event !== 'exit' ) {
						process.exit();
					}
				} )
			);
		},
		// Tải lại trang khi sửa template PHP hoặc theme.json.
		handleHotUpdate( { file, server } ) {
			if ( file.endsWith( '.php' ) || file.endsWith( 'theme.json' ) ) {
				server.ws.send( { type: 'full-reload' } );
			}
		},
	};
}

export default defineConfig( ( { command } ) => ( {
	// Build dùng đường dẫn tương đối để CSS trỏ đúng ảnh/font trong dist/.
	base: command === 'build' ? './' : '/',

	// Ảnh tĩnh của theme: assets/images/foo.png → dist/images/foo.png (đã tối ưu).
	publicDir: 'assets',

	plugins: [
		tailwindcss(),
		wordpressHotFile(),
		ViteImageOptimizer( {
			includePublic: true,
			logStats: true,
			png: { quality: 80 },
			jpeg: { quality: 80, mozjpeg: true },
			jpg: { quality: 80, mozjpeg: true },
			webp: { quality: 80 },
			avif: { quality: 60 },
			// SVGO v4 mặc định giữ viewBox nên SVG vẫn co giãn được.
			svg: {
				multipass: true,
				plugins: [ 'preset-default' ],
			},
		} ),
	],

	build: {
		outDir: 'dist',
		emptyOutDir: true,
		manifest: true,
		rollupOptions: {
			input: {
				main: path.resolve( import.meta.dirname, 'src/js/main.js' ),
				editor: path.resolve( import.meta.dirname, 'src/css/editor.css' ),
			},
		},
	},

	server: {
		host: DEV_HOST,
		port: DEV_PORT,
		strictPort: true,
		origin: DEV_URL,
		// Cho phép trang WordPress local (localhost, *.test, *.local) nạp asset từ dev server.
		cors: {
			origin: /^https?:\/\/(localhost|127\.0\.0\.1|[\w-]+\.(test|local|localhost))(:\d+)?$/,
		},
		watch: {
			ignored: [ '**/dist/**', '**/node_modules/**', '**/vendor/**' ],
		},
	},
} ) );
