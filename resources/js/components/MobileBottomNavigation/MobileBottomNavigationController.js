import { eventBus } from '../../eventBus.js'

export default {
  name: 'MobileBottomNavigation',

  data() {
    return {}
  },

  methods: {
    openLandingCallback() {
      eventBus.$emit('showCallbackFormNew', null, 'otpravka-formy', true)
    },
    openBookingWidget() {
      eventBus.$emit('openBookingWidgetV3', 'otpravka-formy')
    },
  },
}
