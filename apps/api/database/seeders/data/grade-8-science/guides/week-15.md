# Week 15 · Speakers, Microphones and Digital Signals

**Standards:** MS-PS4-3 Support the claim that digitized signals are a more reliable way to send information than analog signals · MS-PS2-3 Ask questions about the factors that affect the strength of electric and magnetic forces
**This week:** how speakers and microphones use magnets and coils, what a signal is, the difference between analog and digital signals, and why digital signals are the more reliable way to send and store information

## What you will learn

- A **speaker** turns an electric signal into sound with a coil, a magnet and a cone. A **microphone** does the reverse.
- An **analog signal** changes smoothly and can take any value. A **digital signal** uses only two values, 0 and 1.
- **Noise** creeps into every signal. A digital receiver can throw small noise away; an analog receiver cannot.
- Digital information can be copied again and again **without losing quality**.

## Words to know

| Word | What it means |
|---|---|
| Signal | A pattern that carries information from one place to another. |
| Analog signal | A signal that varies smoothly and can take any value in a range. |
| Digital signal | A signal made only of two values, 0 and 1. |
| Bit | One binary digit: a single 0 or 1. |
| Noise | Unwanted changes that get into a signal. |
| Digitize | To turn an analog signal into numbers stored as bits. |

## Inside a speaker

Most speakers, from stadium systems to tiny earbuds, have three main parts: a **permanent magnet**, a **coil** of wire, and a light **cone** or plate attached to the coil. The music arrives as an electric current that keeps changing. While current flows, the coil is an electromagnet, so the permanent magnet pushes and pulls on it. As the current changes thousands of times a second, the coil and cone shake back and forth and push on the air. That vibration travels out as a sound wave.

The factors from Week 12 control the sound. A bigger current makes a stronger electromagnet, so the cone moves farther and the sound wave has a larger **amplitude**: it is louder. How fast the current changes sets how fast the cone vibrates, which sets the **frequency** and the pitch.

## Inside a microphone

A simple microphone is a speaker run backward. Sound waves push a thin plate that is attached to a coil sitting near a magnet. When a coil moves in a magnet's field, a current is made in the wire. So the plate's vibrations become a changing current with the same pattern as the sound: an electrical copy of the voice.

## Analog and digital

The current from a microphone is an **analog signal**: it rises and falls smoothly, matching the shape of the sound wave, and it can have any value in between.

A **digital signal** sends the same information as numbers, written with only two digits, 0 and 1. To **digitize** a sound, a device measures the analog signal many thousands of times every second and stores each measurement as a string of bits. Text works the same way: in one common code, the capital letter A is stored as the eight bits 01000001.

## Why digital is more reliable

**Noise** sneaks into every signal: static from nearby electrical devices, a scratch on a record, hiss on a tape. With an analog signal, any value is allowed, so the receiver cannot tell the noise from the message. The noise becomes part of the signal for good, and every copy adds a little more.

A digital receiver has an easier job. It only has to decide, for each bit, "Is this a 0 or a 1?" A bit that should be 1 but arrives a little low is still much closer to 1 than to 0, so it is read correctly, and the noise is thrown away. Engineers also add extra **check bits** that let the receiver spot a bit that did flip and fix it or ask for it again.

**An analogy.** Whisper a sentence down a line of ten people and it ends up garbled, because each person adds a little error. Spell it out letter by letter, with each person checking every letter, and the tenth person gets exactly the first person's words. Digital copying works like the second way.

## Try it: an investigation

**Question:** Is a number sent by flashlight more reliable as brightness (analog) or as on-off flashes (digital)?

**You need:** a flashlight, a partner across a room, a sheet of paper, and a third person to act as "noise."

1. **Analog:** Agree that dim means 1, medium means 4 and bright means 7 (cover the flashlight with layers of paper). Send ten numbers as brightness while the "noise" person waves a sheet of paper in the beam. Your partner writes down each number.
2. **Digital:** Agree on a code of three flashes, on = 1 and off = 0, so 1 is off-off-on, 4 is on-off-off and 7 is on-on-on. Send ten numbers the same way, with the same noise.
3. Count the mistakes for each method.

**What to notice:** Waving paper changes the brightness a little, which confuses the analog reading. It rarely turns an "on" into an "off," so the digital code survives.

**Stay safe:** Never shine a flashlight into anyone's eyes.

## Watch out for this mistake

Many people think "analog" means old and "digital" means electric or modern. The words describe how a signal stands for information: smoothly, with any value, or as 0s and 1s. Even a brand-new microphone makes an analog signal first, and a chip digitizes it afterward.

## For grown-ups at home

Ask your teen to name three things at home that send digital signals and one that has a speaker, and to explain how the speaker makes sound.

## Check yourself

1. What three main parts does a common speaker have?
2. What is the main difference between an analog and a digital signal?
3. Why can a digital receiver remove noise?
4. Name one way engineers help a receiver catch a bit that flipped.

*Answers:* (1) A permanent magnet, a coil of wire and a cone. (2) An analog signal can take any value; a digital signal uses only 0 and 1. (3) It only has to decide whether each bit is a 0 or a 1, so small changes do not matter. (4) They add extra check bits to the message.

---

*Written for this course by 24 Hour Classroom; © 2026 24 Hour Classroom, licensed under CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/). Unit sequence follows OpenSciEd Middle School unit 8.3 (CC BY 4.0), which did not review or endorse this course. Investigation data invented for this course. Standards codes: Next Generation Science Standards (NGSS Lead States, 2013); NGSS is a registered trademark of WestEd, which was not involved in this course and does not endorse it.*
