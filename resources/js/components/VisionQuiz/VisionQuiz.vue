<template>
  <form class="rounded-20 bg-white p-4 md:p-7" @submit.prevent="advance">
    <div v-if="question" class="mb-5">
      <div class="flex flex-wrap justify-between gap-1 text-sm font-medium">
        <span>Вопрос {{ step + 1 }} из {{ total }}</span>
        <span>{{ question.multiple ? 'Можно выбрать несколько' : 'Выберите один ответ' }}</span>
      </div>
      <div class="mt-3 h-2 rounded-full bg-surface-subdued overflow-hidden">
        <div class="h-full rounded-full bg-action-primary motion-safe:transition-all"
          :style="{ width: ((step + 1) / total * 100) + '%' }"></div>
      </div>
    </div>

    <h3 ref="heading" tabindex="-1" class="text-xl md:text-2xl font-semibold leading-tight outline-none scroll-mt-32">
      {{ title }}
    </h3>
    <div v-if="question" :key="step" class="grid md:grid-cols-2 gap-3 mt-5" role="group" :aria-label="title">
      <button v-for="(answer, i) in question.answers" :key="i" type="button"
        :aria-pressed="String(selected.includes(i))" @click="choose(i)"
        class="flex items-center gap-3 rounded-xl border p-3 md:p-4 text-left leading-snug font-medium transition-colors hover:border-action-primary"
        :class="selected.includes(i) ? 'border-action-primary bg-action-primary-light' : 'border-default'">
        <span class="flex items-center justify-center shrink-0 w-5 h-5 border"
          :class="[question.multiple ? 'rounded' : 'rounded-full',
            selected.includes(i) ? 'bg-action-primary border-action-primary' : 'border-icon-subdued']">
          <svg v-if="selected.includes(i)" aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="white" stroke-width="2.5">
            <path d="M5 10l3 3 7-7"/>
          </svg>
        </span>
        {{ answer.text }}
      </button>
    </div>

    <p v-else-if="sent" class="mt-3" role="status">Мы получили ваши ответы. Специалист свяжется с вами и поможет подобрать приём.</p>
    <div v-else class="mt-4 space-y-4">
      <p>Оставьте контакты и выберите, как с вами связаться.</p>
      <text-field v-model="form.name" label="Имя родителя" name="name" autocomplete="name" required :error="form.getError('name')" />
      <text-field v-model="form.phone" label="Телефон" name="phone" type="phone" placeholder="(999) 999-99-99" required :error="form.getError('phone')" />
      <label class="block">
        Удобный способ связи
        <select v-model="form.contact_method" name="contact_method" required
          class="mt-1 block w-full rounded-md border border-default px-5 py-3 text-black focus:ring-interactive">
          <option>Звонок</option>
          <option>Telegram</option>
          <option>WhatsApp</option>
        </select>
      </label>
      <label class="flex gap-2 items-start text-sm">
        <input v-model="form.privacy" type="checkbox" class="mt-1 rounded" required>
        <span>Соглашаюсь на обработку <a class="underline" href="/documents" target="_blank" rel="noopener">персональных данных</a></span>
      </label>
      <p v-if="error" role="alert" class="text-critical">{{ error }}</p>
    </div>
    <div v-if="!sent" class="mt-6 flex flex-col-reverse sm:flex-row sm:items-center gap-3">
      <button v-if="step" type="button" class="rounded-xl border border-interactive px-6 py-3 font-semibold"
        :disabled="form.processing" @click="move(-1)">Назад</button>
      <div class="hidden sm:block flex-1"></div>
      <slot name="primary" :label="nextLabel" :disabled="disabled"></slot>
    </div>
  </form>
</template>

<script>
import TextField from '../TextField'
import { Form } from '../../utilities/form'
import { getCurrentCityName } from '../../utilities/currentCity'
import { getUtmParameters } from '../../utilities/utmParameters'
import { formatComment, toggleAnswer } from './answers.mjs'

export default {
  components: { TextField },
  props: { quiz: { type: Object, required: true }, trackLanding: Boolean },
  data() {
    return {
      step: 0,
      choices: this.quiz.questions.map(() => []),
      form: new Form({
        name: '', phone: '', privacy: false, city: getCurrentCityName(),
        contact_method: 'Звонок', comment: '',
        ...getUtmParameters(), type: 'callback_form',
      }),
      sent: false,
      error: '',
    }
  },
  computed: {
    total() { return this.quiz.questions.length },
    question() { return this.quiz.questions[this.step] },
    selected() { return this.choices[this.step] },
    title() {
      if (this.question) return this.question.title
      return this.sent ? 'Спасибо! Заявка принята' : 'Запись на приём'
    },
    disabled() {
      if (this.question) return !this.selected.length
      return this.sent || this.form.processing || !this.form.privacy
    },
    nextLabel() {
      if (this.question) return this.step === this.total - 1 ? 'Перейти к записи' : 'Дальше'
      return this.form.processing ? 'Отправляем…' : 'Отправить заявку'
    },
  },
  methods: {
    choose(index) {
      this.$set(this.choices, this.step, toggleAnswer(this.question, this.selected, index))
    },
    move(offset) {
      this.step += offset
      this.$nextTick(() => {
        const heading = this.$refs.heading
        heading.focus({ preventScroll: true })
        if (heading.getBoundingClientRect().top < 120) {
          heading.scrollIntoView({ block: 'start' })
        }
      })
    },
    async advance() {
      if (this.disabled) return
      if (this.question) return this.move(1)
      this.form.comment = formatComment(this.quiz.questions, this.choices)
      this.error = ''
      try {
        const result = await this.form.post('/api/callback')
        if (this.trackLanding && result?.response !== 'ok') throw new Error('Callback failed')
        this.sent = true
        this.move(0)
      } catch (error) {
        this.error = error.response?.status === 429
          ? 'Заявка уже отправлена. Попробуйте позже.'
          : 'Не удалось отправить заявку. Проверьте данные и попробуйте ещё раз.'
        return
      }
      if (this.trackLanding && typeof window.ym === 'function') {
        window.ym(94302729, 'reachGoal', 'lead_kviz')
      }
    },
  },
}
</script>
