import React, { useEffect, useState } from "react";
import { useParams } from "react-router-dom";
import PageHero from "../../Components/PageHero/PageHero";
import { images } from "../Data/siteData";
import "./Rooms.css";

const WEBSITE_DATA_API_URL =
  "http://localhost/elite_escape/api/get_website_data.php";
const BOOKING_API_URL =
  "http://localhost/elite_escape/api/website_submit.php";

const PHONE_REGEX = /^[6-9]\d{9}$/;

const normalizePhone = (rawPhone) => {
  const digits = String(rawPhone || "").replace(/\D/g, "");
  if (digits.length === 12 && digits.startsWith("91")) return digits.slice(2);
  if (digits.length === 11 && digits.startsWith("0")) return digits.slice(1);
  return digits;
};

const DEFAULT_ROOMS = [
  {
    id: 1,
    room_no: "101",
    room_type: "Heritage Royal Suite",
    price_per_night: 6500,
    max_guests: 3,
    status: "Available",
    description:
      "Spacious suite featuring warm cream & gold interiors, king bed, lounge area, and garden view.",
    amenities: "King Bed, Free Wi-Fi, Balcony, Air Conditioning, Room Service",
    image: images?.heroSlides?.[0] || images?.rooms?.[0] || "",
  },
  {
    id: 2,
    room_no: "202",
    room_type: "Champagne Deluxe Room",
    price_per_night: 4200,
    max_guests: 2,
    status: "Available",
    description:
      "Elegant deluxe room designed with refined accents, plush bedding, and modern comforts.",
    amenities: "Queen Bed, Free Wi-Fi, Smart TV, Coffee Maker, Work Desk",
    image: images?.heroSlides?.[1] || images?.rooms?.[1] || "",
  },
  {
    id: 3,
    room_no: "301",
    room_type: "Espresso Family Villa",
    price_per_night: 8800,
    max_guests: 5,
    status: "Available",
    description:
      "Ideal for families and group stays with extra living space, dining nook, and private patio.",
    amenities: "2 Bedrooms, Free Wi-Fi, Private Patio, Mini Bar, 24/7 Concierge",
    image: images?.heroSlides?.[2] || images?.rooms?.[2] || "",
  },
];

const HOTEL_FACILITIES = [
  {
    id: "wifi",
    title: "High-Speed Complimentary Wi-Fi",
    category: "Connectivity",
    description:
      "Seamless high-speed internet across all suites, lounges, and dining areas.",
  },
  {
    id: "dining",
    title: "In-House Fine Dining & Room Service",
    category: "Dining",
    description:
      "Freshly prepared multi-cuisine meals and beverages delivered to your room or table.",
  },
  {
    id: "lounge",
    title: "Relaxation Lounge & Leisure Deck",
    category: "Wellness",
    description:
      "Calm, well-appointed spaces to unwind after travel or busy days.",
  },
  {
    id: "concierge",
    title: "24/7 Front Desk & Concierge",
    category: "Hospitality",
    description:
      "Round-the-clock assistance for check-ins, local guidance, and custom requests.",
  },
  {
    id: "parking",
    title: "Secure Valet & Guest Parking",
    category: "Convenience",
    description:
      "Safe, monitored parking space with smooth arrival and departure support.",
  },
  {
    id: "power",
    title: "Power Backup & Climate Control",
    category: "Comfort",
    description:
      "Uninterrupted power supply and comfortable room climate throughout your stay.",
  },
];

export default function Rooms({ t = {}, language = "en", standalone = true }) {
  const { roomId } = useParams();

  const [rooms, setRooms] = useState([]);
  const [selectedType, setSelectedType] = useState("All");
  const [loadingRooms, setLoadingRooms] = useState(true);
  const [roomsNotice, setRoomsNotice] = useState("");

  // Booking Modal State
  const [selectedRoom, setSelectedRoom] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [bookingFeedback, setBookingFeedback] = useState(null);
  const [bookingForm, setBookingForm] = useState({
    guest_name: "",
    email: "",
    phone: "",
    check_in: "",
    check_out: "",
  });

  const fetchRooms = async () => {
    setLoadingRooms(true);
    setRoomsNotice("");

    try {
      const res = await fetch(WEBSITE_DATA_API_URL, {
        credentials: "include",
      });

      if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
      }

      const data = await res.json();
      const apiRooms = Array.isArray(data?.rooms) ? data.rooms : [];

      if (apiRooms.length > 0) {
        setRooms(apiRooms);
      } else {
        setRooms(DEFAULT_ROOMS);
        setRoomsNotice("Database me abhi rooms empty hain — sample rooms dikh rahe hain.");
      }
    } catch (err) {
      console.error("Rooms fetch error:", err);
      setRooms(DEFAULT_ROOMS);
      setRoomsNotice(
        "Live rooms API se connect nahi ho paya — sample rooms dikh rahe hain."
      );
    } finally {
      setLoadingRooms(false);
    }
  };

  useEffect(() => {
    fetchRooms();
  }, []);

  useEffect(() => {
    if (!roomId || rooms.length === 0) return;
    const matched = rooms.find(
      (r) =>
        String(r.id) === String(roomId) ||
        String(r.room_no) === String(roomId)
    );
    if (matched) {
      openBookingModal(matched);
    }
  }, [roomId, rooms]);

  const roomTypes = [
    "All",
    ...Array.from(
      new Set(rooms.map((r) => r.room_type || r.room_name).filter(Boolean))
    ),
  ];

  const filteredRooms =
    selectedType === "All"
      ? rooms
      : rooms.filter((r) => (r.room_type || r.room_name) === selectedType);

  const openBookingModal = (room) => {
    const today = new Date().toISOString().split("T")[0];
    const tomorrow = new Date(Date.now() + 86400000)
      .toISOString()
      .split("T")[0];

    setSelectedRoom(room);
    setBookingFeedback(null);
    setBookingForm({
      guest_name: "",
      email: "",
      phone: "",
      check_in: today,
      check_out: tomorrow,
    });
  };

  const closeBookingModal = () => {
    setSelectedRoom(null);
    setBookingFeedback(null);
  };

  const calculateNights = (checkIn, checkOut) => {
    if (!checkIn || !checkOut) return 0;
    const d1 = new Date(checkIn);
    const d2 = new Date(checkOut);
    const diff = Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24));
    return diff > 0 ? diff : 0;
  };

  const handleConfirmBooking = async (e) => {
    e.preventDefault();
    if (!selectedRoom) return;

    const cleanName = bookingForm.guest_name.trim();
    const cleanEmail = bookingForm.email.trim();
    const cleanPhone = normalizePhone(bookingForm.phone);
    const nights = calculateNights(bookingForm.check_in, bookingForm.check_out);
    const roomTypeVal =
      selectedRoom.room_type || selectedRoom.room_name || "Standard";
    const rateVal = Number(selectedRoom.price_per_night ?? 4500);

    if (!cleanName) {
      setBookingFeedback({ type: "error", message: "Please enter your full name." });
      return;
    }

    if (!PHONE_REGEX.test(cleanPhone)) {
      setBookingFeedback({
        type: "error",
        message: "Please enter a valid 10-digit mobile number.",
      });
      return;
    }

    if (!bookingForm.check_in || !bookingForm.check_out || nights <= 0) {
      setBookingFeedback({
        type: "error",
        message: "Check-Out Date must be after Check-In Date.",
      });
      return;
    }

    setSubmitting(true);
    setBookingFeedback(null);

    try {
      const response = await fetch(BOOKING_API_URL, {
        method: "POST",
        credentials: "include",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          form_type: "room_booking",
          room_name: roomTypeVal,
          guest_name: cleanName,
          email: cleanEmail,
          phone: cleanPhone,
          check_in: bookingForm.check_in,
          check_out: bookingForm.check_out,
          price_per_night: rateVal,
        }),
      });

      const data = await response.json();

      if (response.ok && data.success === true) {
        setBookingFeedback({
          type: "success",
          message:
            data.message ||
            `Booking confirmed for ${roomTypeVal} (${nights} night(s))!`,
        });
        setBookingForm((prev) => ({
          ...prev,
          guest_name: "",
          email: "",
          phone: "",
        }));
        fetchRooms();
      } else {
        setBookingFeedback({
          type: "error",
          message: data.message || "Room booking complete nahi ho saki.",
        });
      }
    } catch (err) {
      setBookingFeedback({
        type: "error",
        message:
          "Server se connect nahi ho pa raha. XAMPP me Apache aur MySQL check karein.",
      });
    } finally {
      setSubmitting(false);
    }
  };

  const activeRate = selectedRoom
    ? Number(selectedRoom.price_per_night ?? 4500)
    : 0;
  const activeNights = calculateNights(
    bookingForm.check_in,
    bookingForm.check_out
  );
  const estimatedTotal = activeNights > 0 ? activeNights * activeRate : 0;

  return (
    <>
      {standalone && (
        <PageHero
          tag={t?.rooms?.tag || "Stay & Comfort"}
          title={t?.rooms?.title || "Rooms & Facilities"}
          subtitle={
            t?.rooms?.subtitle ||
            "Thoughtfully crafted rooms and signature amenities designed for a serene stay."
          }
          image={images?.heroSlides?.[0] || images?.rooms?.[0]}
        />
      )}

      {/* Rooms Section */}
      <section
        id="rooms"
        className="section bg-heritage-pattern"
        style={{ backgroundColor: "#fcf9f2", color: "#2c1e16" }}
      >
        <div className="wrap">
          <div className="section-header-center">
            <span className="eyebrow">ACCOMMODATIONS</span>
            <h2>Luxury Rooms & Suites</h2>
            <div className="title-bar" />
            <p>
              Choose from our comfortable rooms and suites for a restful stay at
              Elite Escape.
            </p>
          </div>

          {roomsNotice && (
            <div
              style={{
                background: "#f5ebd9",
                border: "1px solid #d6c3a5",
                color: "#2c1e16",
                padding: "10px 16px",
                borderRadius: "8px",
                marginBottom: "20px",
                textAlign: "center",
                fontSize: "14px",
              }}
            >
              {roomsNotice}
            </div>
          )}

          {/* Room Type Filter */}
          <div
            style={{
              display: "flex",
              gap: "10px",
              flexWrap: "wrap",
              justifyContent: "center",
              marginBottom: "28px",
            }}
          >
            {roomTypes.map((type) => (
              <button
                key={type}
                type="button"
                className={
                  selectedType === type
                    ? "btn btn-amber btn-sm"
                    : "btn btn-outline-red btn-sm"
                }
                onClick={() => setSelectedType(type)}
              >
                {type}
              </button>
            ))}
          </div>

          {/* Rooms Grid */}
          {loadingRooms ? (
            <p style={{ textAlign: "center" }}>Loading rooms...</p>
          ) : filteredRooms.length === 0 ? (
            <p style={{ textAlign: "center" }}>
              Is category me abhi koi room available nahi hai.
            </p>
          ) : (
            <div
              style={{
                display: "grid",
                gridTemplateColumns: "repeat(auto-fill, minmax(300px, 1fr))",
                gap: "24px",
              }}
            >
              {filteredRooms.map((room, idx) => {
                const id = room.id ?? idx;
                const roomNo = room.room_no ? `Room #${room.room_no}` : "";
                const title =
                  room.room_type || room.room_name || `Room ${idx + 1}`;
                const price = Number(room.price_per_night ?? 4500);
                const statusLabel = room.status || "Available";
                const isOccupied =
                  String(statusLabel).toLowerCase() === "occupied" ||
                  String(statusLabel).toLowerCase() === "booked";
                const imgSrc =
                  room.image ||
                  room.image_url ||
                  images?.rooms?.[idx] ||
                  images?.heroSlides?.[idx % (images?.heroSlides?.length || 1)] ||
                  "";

                const amenityList = Array.isArray(room.amenities)
                  ? room.amenities
                  : typeof room.amenities === "string"
                  ? room.amenities
                      .split(",")
                      .map((a) => a.trim())
                      .filter(Boolean)
                  : [];

                return (
                  <div
                    key={id}
                    style={{
                      background: "#ffffff",
                      border: "1px solid #e5dccb",
                      borderRadius: "14px",
                      overflow: "hidden",
                      display: "flex",
                      flexDirection: "column",
                      justifyContent: "space-between",
                      boxShadow: "0 6px 20px rgba(44, 30, 22, 0.06)",
                    }}
                  >
                    <div>
                      {imgSrc && (
                        <div style={{ height: "200px", overflow: "hidden" }}>
                          <img
                            src={imgSrc}
                            alt={title}
                            style={{
                              width: "100%",
                              height: "100%",
                              objectFit: "cover",
                              display: "block",
                            }}
                          />
                        </div>
                      )}

                      <div style={{ padding: "18px" }}>
                        <div
                          style={{
                            display: "flex",
                            justifyContent: "space-between",
                            alignItems: "center",
                            marginBottom: "8px",
                          }}
                        >
                          <span
                            style={{
                              fontSize: "12px",
                              fontWeight: "600",
                              color: "#8c6239",
                              textTransform: "uppercase",
                            }}
                          >
                            {roomNo || `Up to ${room.max_guests || 2} Guests`}
                          </span>
                          <span
                            style={{
                              fontSize: "12px",
                              padding: "3px 10px",
                              borderRadius: "12px",
                              background: isOccupied ? "#fff3e0" : "#e8f5e9",
                              color: isOccupied ? "#e65100" : "#2e7d32",
                              fontWeight: "600",
                            }}
                          >
                            {statusLabel}
                          </span>
                        </div>

                        <h3 style={{ margin: "4px 0 8px", color: "#2c1e16" }}>
                          {title}
                        </h3>

                        {room.description && (
                          <p
                            style={{
                              fontSize: "14px",
                              color: "#5a4636",
                              margin: "0 0 12px",
                              lineHeight: 1.5,
                            }}
                          >
                            {room.description}
                          </p>
                        )}

                        {amenityList.length > 0 && (
                          <div
                            style={{
                              display: "flex",
                              flexWrap: "wrap",
                              gap: "6px",
                              marginTop: "10px",
                            }}
                          >
                            {amenityList.slice(0, 4).map((am, i) => (
                              <span
                                key={i}
                                style={{
                                  fontSize: "11px",
                                  background: "#f5ebd9",
                                  color: "#2c1e16",
                                  padding: "4px 8px",
                                  borderRadius: "6px",
                                }}
                              >
                                {am}
                              </span>
                            ))}
                          </div>
                        )}
                      </div>
                    </div>

                    <div
                      style={{
                        display: "flex",
                        justifyContent: "space-between",
                        alignItems: "center",
                        padding: "14px 18px",
                        background: "#fcf9f2",
                        borderTop: "1px solid #f2eadc",
                      }}
                    >
                      <div>
                        <strong style={{ fontSize: "18px", color: "#2c1e16" }}>
                          ₹{price.toFixed(0)}
                        </strong>
                        <span style={{ fontSize: "12px", color: "#6e5846" }}>
                          {" "}
                          / night
                        </span>
                      </div>

                      <button
                        type="button"
                        className="btn btn-amber btn-sm"
                        onClick={() => openBookingModal(room)}
                      >
                        Book Now
                      </button>
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>
      </section>

      {/* Facilities Section */}
      <section
        id="facilities"
        className="section"
        style={{ backgroundColor: "#f5ebd9", color: "#2c1e16" }}
      >
        <div className="wrap">
          <div className="section-header-center">
            <span className="eyebrow">GUEST AMENITIES</span>
            <h2>Hotel Facilities & Services</h2>
            <div className="title-bar" />
            <p>
              Everything you need for a smooth, relaxing, and memorable stay.
            </p>
          </div>

          <div
            style={{
              display: "grid",
              gridTemplateColumns: "repeat(auto-fill, minmax(260px, 1fr))",
              gap: "20px",
            }}
          >
            {HOTEL_FACILITIES.map((fac) => (
              <div
                key={fac.id}
                style={{
                  background: "#fcf9f2",
                  border: "1px solid #e3d5bc",
                  borderRadius: "12px",
                  padding: "20px",
                }}
              >
                <span
                  style={{
                    fontSize: "11px",
                    fontWeight: "700",
                    textTransform: "uppercase",
                    color: "#8c6239",
                    letterSpacing: "0.06em",
                  }}
                >
                  {fac.category}
                </span>
                <h3
                  style={{
                    margin: "6px 0 8px",
                    color: "#2c1e16",
                    fontSize: "18px",
                  }}
                >
                  {fac.title}
                </h3>
                <p
                  style={{
                    margin: 0,
                    fontSize: "14px",
                    color: "#5a4636",
                    lineHeight: 1.5,
                  }}
                >
                  {fac.description}
                </p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Room Booking Modal */}
      {selectedRoom && (
        <div className="room-modal-backdrop" onClick={closeBookingModal}>
          <div className="room-modal-card" onClick={(e) => e.stopPropagation()}>
            <div className="room-modal-header">
              <div>
                <span className="eyebrow">
                  RESERVE YOUR STAY{" "}
                  {selectedRoom.room_no ? `• ROOM #${selectedRoom.room_no}` : ""}
                </span>
                <h3>
                  {selectedRoom.room_type ||
                    selectedRoom.room_name ||
                    "Book Room"}
                </h3>
              </div>
              <button
                type="button"
                className="room-modal-close"
                onClick={closeBookingModal}
              >
                &times;
              </button>
            </div>

            {bookingFeedback && (
              <div className={`room-booking-alert ${bookingFeedback.type}`}>
                {bookingFeedback.message}
              </div>
            )}

            <form className="room-booking-form" onSubmit={handleConfirmBooking}>
              <label>
                Your Full Name
                <input
                  type="text"
                  placeholder="Enter your name"
                  value={bookingForm.guest_name}
                  onChange={(e) =>
                    setBookingForm({ ...bookingForm, guest_name: e.target.value })
                  }
                  required
                />
              </label>

              <label>
                Email (Optional)
                <input
                  type="email"
                  placeholder="guest@example.com"
                  value={bookingForm.email}
                  onChange={(e) =>
                    setBookingForm({ ...bookingForm, email: e.target.value })
                  }
                />
              </label>

              <label>
                Phone Number
                <input
                  type="tel"
                  maxLength={15}
                  placeholder="9876543210"
                  value={bookingForm.phone}
                  onChange={(e) =>
                    setBookingForm({
                      ...bookingForm,
                      phone: e.target.value.replace(/[^\d+\s-]/g, ""),
                    })
                  }
                  required
                />
              </label>

              <div
                style={{
                  display: "grid",
                  gridTemplateColumns: "1fr 1fr",
                  gap: "12px",
                }}
              >
                <label>
                  Check-In Date
                  <input
                    type="date"
                    value={bookingForm.check_in}
                    onChange={(e) =>
                      setBookingForm({ ...bookingForm, check_in: e.target.value })
                    }
                    required
                  />
                </label>

                <label>
                  Check-Out Date
                  <input
                    type="date"
                    value={bookingForm.check_out}
                    onChange={(e) =>
                      setBookingForm({
                        ...bookingForm,
                        check_out: e.target.value,
                      })
                    }
                    required
                  />
                </label>
              </div>

              {activeNights > 0 && (
                <div
                  style={{
                    background: "#fcf9f2",
                    border: "1px solid #e5dccb",
                    padding: "10px 12px",
                    borderRadius: "8px",
                    fontSize: "14px",
                    display: "flex",
                    justifyContent: "space-between",
                  }}
                >
                  <span>
                    {activeNights} Night(s) &times; ₹{activeRate.toFixed(0)}
                  </span>
                  <strong>₹{estimatedTotal.toFixed(2)}</strong>
                </div>
              )}

              <button
                type="submit"
                className="btn btn-amber"
                disabled={submitting}
              >
                {submitting ? "Confirming Booking..." : "Confirm Room Booking"}
              </button>
            </form>
          </div>
        </div>
      )}
    </>
  );
}