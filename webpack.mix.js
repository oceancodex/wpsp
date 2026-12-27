import * as glob from 'glob';
import mix from 'laravel-mix';
import webpack from 'webpack';

mix.disableNotifications();

/**
 * Mix không có import.meta.env như Vite: khi build, thay import.meta.env.VITE_* bằng giá trị trong .env.
 * Mix cũng không tự thay ${TÊN_BIẾN} nằm trong giá trị.
 */
const env = Object.entries(process.env)
	.filter(([name]) => name.startsWith('VITE_'))
	.map(([name, value]) => [
		'import.meta.env.' + name,
		JSON.stringify(value.replace(/\$\{(\w+)}/g, (text, key) => process.env[key] ?? text)),
	]);

mix.webpackConfig({
	plugins: [new webpack.DefinePlugin(Object.fromEntries(env))],
});

glob.sync('resources/css/**/*.css').forEach(file => {
	let filePath = `public/css/${file.replace(/^resources[\\/]+css[\\/]+/, '').replace('.css', '.min.css')}`;
	mix.css(file, filePath).options({
		processCssUrls: false
	});
});

glob.sync('resources/scss/**/*.scss').forEach(file => {
    let filePath = `public/scss/${file.replace(/^resources[\\/]+scss[\\/]+/, '').replace('.scss', '.min.css')}`;
    mix.sass(file, filePath).options({
        processCssUrls: false
    });
});

glob.sync('resources/ts/**/*.ts').filter(file => !file.endsWith('.d.ts')).forEach(file => {
    let filePath = `public/ts/${file.replace(/^resources[\\/]+ts[\\/]+/, '').replace('.ts', '.min.js')}`;
    mix.ts(file, filePath)
        /*.webpackConfig({
            module:  {
                rules: [
                    {
                        test:    /\.tsx?$/,
                        loader:  'ts-loader',
                        exclude: /node_modules/,
                    },
                ],
            }
        })*/;
});

glob.sync('resources/js/**/*.js').forEach(file => {
	let filePath = `public/js/${file.replace(/^resources[\\/]+js[\\/]+/, "").replace(".js", ".min.js")}`;
    mix.js(file, filePath);
});