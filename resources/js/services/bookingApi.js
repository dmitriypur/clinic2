import axios from "axios";
import { getBranchSortOrders } from "./bookingOrdering";

const BOOKING_API_TIMEOUT_MS = 30000;

function getMetrikaClientId() {
  return new Promise((resolve) => {
    if (typeof window.ym !== "function") return resolve(null);

    const timer = setTimeout(() => resolve(null), 400);
    try {
      window.ym(94302729, "getClientID", (id) => {
        clearTimeout(timer);
        resolve(id);
      });
    } catch {
      clearTimeout(timer);
      resolve(null);
    }
  });
}

function getBookingApiBaseUrl() {
  const baseURL = String(window.config?.booking?.apiBaseUrl || "")
    .trim()
    .replace(/\/+$/, "");

  if (!baseURL) {
    throw new Error("Booking API base URL is not configured");
  }

  return baseURL;
}

/**
 * API сервис для работы с виджетом онлайн-записи
 * Интеграция с adminzrenie.ru API
 */
class BookingApiService {
  constructor() {
    this.baseURL = getBookingApiBaseUrl();

    this.client = axios.create({
      baseURL: this.baseURL,
      timeout: BOOKING_API_TIMEOUT_MS,
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
    });

    // Интерцептор для обработки ошибок
    this.client.interceptors.response.use(
      (response) => response,
      (error) => {
        console.error("Booking API Error:", error);
        return Promise.reject(error);
      }
    );
  }

  sortListByOrder(list, resolveOrder) {
    return [...(list || [])]
      .map((item, index) => ({
        item,
        index,
        sortOrder: resolveOrder(item),
      }))
      .sort((left, right) => {
        if (left.sortOrder === null && right.sortOrder === null) {
          return left.index - right.index;
        }

        if (left.sortOrder === null) {
          return 1;
        }

        if (right.sortOrder === null) {
          return -1;
        }

        if (left.sortOrder === right.sortOrder) {
          return left.index - right.index;
        }

        return left.sortOrder - right.sortOrder;
      })
      .map(({ item }) => item);
  }

  sortBranches(list, clinicId) {
    const clinicOrders = getBranchSortOrders()?.[String(clinicId)] || {};

    return this.sortListByOrder(list, (branch) => {
      const order = clinicOrders[String(branch?.id)];

      return Number.isFinite(Number(order)) ? Number(order) : null;
    });
  }

  replaceResponseData(payload, list) {
    if (Array.isArray(payload)) {
      return list;
    }

    if (payload && typeof payload === "object" && Array.isArray(payload.data)) {
      return {
        ...payload,
        data: list,
      };
    }

    return payload;
  }

  getSiteCityId() {
    const siteCityId = Number(window.config?.booking?.siteCityId);

    return Number.isFinite(siteCityId) ? siteCityId : null;
  }

  getBookingProxyParams(params = {}) {
    return {
      site_city_id: this.getSiteCityId() || undefined,
      ...params,
    };
  }

  /**
   * Получить список городов
   * GET /api/v1/cities
   */
  async getCities() {
    try {
      const response = await this.client.get("/cities");
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить список врачей по городу
   * GET /api/v1/cities/{city_id}/doctors
   */
  async getDoctorsByCity(cityId, birthDate = null) {
    try {
      const response = await this.client.get(`/cities/${cityId}/doctors`, {
        params: birthDate ? { birth_date: birthDate } : undefined,
      });
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить слоты врача на дату
   * GET /api/v1/doctors/{doctor_id}/slots?date=YYYY-MM-DD&clinic_id=&branch_id=
   */
  async getDoctorSlots(doctorId, date, clinicId = null, branchId = null) {
    try {
      const response = await this.client.get(`/doctors/${doctorId}/slots`, {
        params: {
          date,
          clinic_id: clinicId || undefined,
          branch_id: branchId || undefined,
          _t: new Date().getTime(),
        },
      });
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить агрегированную доступность слотов для календаря
   * GET /api/v1/booking/calendar-availability
   */
  async getCalendarAvailability({
    doctorId,
    dateFrom,
    dateTo,
    clinicId = null,
    branchId = null,
  }) {
    try {
      const response = await this.client.get(
        "/booking/calendar-availability",
        {
          params: {
            doctor_id: doctorId,
            date_from: dateFrom,
            date_to: dateTo,
            clinic_id: clinicId || undefined,
            branch_id: branchId || undefined,
          },
        }
      );
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Проверить доступность слота (опционально, для 1С)
   * POST /api/v1/applications/check-slot
   */
  async checkSlot(slotData) {
    try {
      const response = await this.client.post(
        "/applications/check-slot",
        slotData
      );
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Создать заявку на запись
   * POST /api/booking/applications
   */
  async createApplication(applicationData) {
    try {
      const clientId = await getMetrikaClientId();
      const yclid = window.config?.booking?.yclid;
      const response = await this.client.post("/api/booking/applications", {
        ...applicationData,
        ...(clientId ? { ym_client_id: String(clientId) } : {}),
        ...(yclid ? { yclid } : {}),
      }, { baseURL: "" });
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить клиники по городу
   * GET /api/v1/cities/{city_id}/clinics
   */
  async getClinicsByCity(cityId) {
    try {
      const response = await this.client.get(`/cities/${cityId}/clinics`);
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить филиалы клиники, обогащённые локальными данными сайта
   * GET /api/booking/clinics/{clinic_id}/branches?city_id=&site_city_id=
   */
  async getClinicBranches(clinicId, cityId = null) {
    try {
      const params = {
        site_city_id: this.getSiteCityId() || undefined,
        city_id: cityId || undefined,
      };

      const response = await axios.get(`/api/booking/clinics/${clinicId}/branches`, {
        params,
      });
      const payload = response.data;
      const list = Array.isArray(payload?.data) ? payload.data : payload || [];

      return this.replaceResponseData(payload, this.sortBranches(list, clinicId));
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить филиалы выбранного врача с доступностью на дату, обогащённые локальными данными сайта
   * GET /api/booking/doctors/{doctor_id}/branches-availability
   */
  async getDoctorBranchesAvailability(doctorId, date, clinicId = null, cityId = null) {
    try {
      const response = await axios.get(
        `/api/booking/doctors/${doctorId}/branches-availability`,
        {
          params: this.getBookingProxyParams({
            date,
            clinic_id: clinicId || undefined,
            city_id: cityId || undefined,
          }),
        }
      );

      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить врачей клиники
   * GET /api/v1/clinics/{clinic_id}/doctors
   */
  async getClinicDoctors(clinicId, birthDate = null, branchId = null) {
    try {
      const response = await this.client.get(`/clinics/${clinicId}/doctors`, {
        params: {
          birth_date: birthDate || undefined,
          branch_id: branchId || undefined,
        },
      });
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить список врачей на выбранную дату, обогащённый локальными данными сайта
   * GET /api/booking/cities/{city_id}/doctors-by-date
   */
  async getDoctorsByDate(cityId, date, birthDate = null) {
    try {
      const response = await axios.get(`/api/booking/cities/${cityId}/doctors-by-date`, {
        params: this.getBookingProxyParams({
          date,
          birth_date: birthDate || undefined,
        }),
      });

      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить подсветку календаря для ветки "выбрать дату"
   * GET /api/booking/cities/{city_id}/doctors-by-date/calendar
   */
  async getDoctorsByDateCalendarAvailability(cityId, dateFrom, dateTo, birthDate = null) {
    try {
      const response = await axios.get(
        `/api/booking/cities/${cityId}/doctors-by-date/calendar`,
        {
          params: this.getBookingProxyParams({
            date_from: dateFrom,
            date_to: dateTo,
            birth_date: birthDate || undefined,
          }),
        }
      );

      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить локальные данные врачей сайта по UUID (external_id)
   * GET /api/booking/doctors?uuids=a,b,c
   */
  async getSiteDoctorsByUuids(uuids = []) {
    try {
      const normalized = Array.from(
        new Set(
          (uuids || [])
            .map((uuid) => String(uuid || "").trim().toLowerCase())
            .filter(Boolean)
        )
      );

      if (!normalized.length) {
        return { data: [] };
      }

      const response = await axios.get("/api/booking/doctors", {
        params: {
          uuids: normalized.join(","),
        },
      });

      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить один обогащённый payload врача для прямого запуска виджета
   * GET /api/booking/doctors/{uuid}/launch?booking_city_id=&site_city_id=&birth_date=
   */
  async getDoctorLaunchPayload(doctorUuid, bookingCityId, birthDate = null) {
    try {
      const normalizedUuid = String(doctorUuid || "").trim().toLowerCase();

      if (!normalizedUuid || !bookingCityId) {
        return { data: null };
      }

      const response = await axios.get(
        `/api/booking/doctors/${encodeURIComponent(normalizedUuid)}/launch`,
        {
          params: this.getBookingProxyParams({
            booking_city_id: bookingCityId,
            birth_date: birthDate || undefined,
          }),
        }
      );

      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Получить информацию о враче
   * GET /api/v1/doctors/{doctor_id}
   */
  async getDoctor(doctorId) {
    try {
      const response = await this.client.get(`/doctors/${doctorId}`);
      return response.data;
    } catch (error) {
      throw this.handleError(error);
    }
  }

  /**
   * Обработка ошибок API
   */
  handleError(error) {
    if (error.code === "ECONNABORTED" || error.code === "ETIMEDOUT") {
      return new Error("Сервис записи не ответил вовремя. Попробуйте ещё раз.");
    }

    if (error.response) {
      const { status, data } = error.response;

      switch (status) {
        case 400:
          return new Error(data.message || "Неверный запрос");
        case 404:
          return new Error("Данные не найдены");
        case 422:
          return {
            message: "Ошибка валидации данных",
            errors: data.errors || {},
            status: 422,
          };
        case 503: {
          const serviceUnavailableError = new Error(
            data.message || "Сервис временно недоступен"
          );
          serviceUnavailableError.status = 503;
          serviceUnavailableError.code = data.code || null;

          return serviceUnavailableError;
        }
        case 500:
          return new Error("Ошибка сервера. Попробуйте позже");
        default:
          return new Error(data.message || "Произошла ошибка");
      }
    } else if (error.request) {
      return new Error("Нет связи с сервером. Проверьте интернет-соединение");
    } else {
      return new Error(error.message || "Произошла ошибка");
    }
  }
}

export default new BookingApiService();
