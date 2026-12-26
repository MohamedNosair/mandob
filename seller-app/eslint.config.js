import js from '@eslint/js'
import pluginVue from 'eslint-plugin-vue'
import globals from 'globals'
import tseslint from 'typescript-eslint'

export default tseslint.config(
  { ignores: ['dist', 'dev-dist', 'coverage', 'e2e-results', 'node_modules'] },
  js.configs.recommended,
  ...tseslint.configs.strict,
  ...pluginVue.configs['flat/essential'],
  {
    files: ['**/*.{ts,vue}'],
    languageOptions: { globals: globals.browser, parserOptions: { parser: tseslint.parser } },
    rules: {
      'no-undef': 'off', // TypeScript already reports undefined names, including types ESLint cannot see.
      'max-lines-per-function': ['warn', { max: 18, skipBlankLines: true, skipComments: true }],
      complexity: ['error', 10],
      'max-depth': ['error', 3],
      'max-params': ['error', 4],
      'vue/no-v-html': 'error',
      'no-console': ['error', { allow: ['warn', 'error'] }],
    },
  },
  // A <script setup> block or a describe() counts as one function for ESLint.
  // So does a composable or a store: one closure by design, whose inner functions stay short.
  { files: ['**/*.vue', 'tests/**', 'e2e/**', 'src/**/use*.ts', 'src/**/*Store.ts'], rules: { 'max-lines-per-function': 'off' } },
)
