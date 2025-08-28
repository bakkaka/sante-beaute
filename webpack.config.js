const Encore = require('@symfony/webpack-encore');

Encore
  .setOutputPath('public/build/')
  .setPublicPath('/build')
  .addEntry('app', './assets/app.js')
  .enableSingleRuntimeChunk()
  .cleanupOutputBeforeBuild()
  .enableSourceMaps(true) // Toujours activé pour le dev
  .enableSassLoader()
  .enableStimulusBridge('./assets/controllers.json')
  .autoProvidejQuery()
  .configureBabel((config) => {
    config.presets = [
      ['@babel/preset-env', {
        useBuiltIns: 'usage',
        corejs: 3,
        targets: "> 0.25%, not dead"
      }]
    ];
  });

module.exports = Encore.getWebpackConfig();