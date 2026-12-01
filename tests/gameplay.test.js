// tests/gameplay.test.js
const {
    getGame,
    setGame,
    createNewGame,
    calculateMapDimensions,
    generateSpawnPoints,
    initializeGame,
    processMove,
    runSingleTickLogic,
    splitTimeline,
    findValidAdjacentTile,
    calculatePlayerStats,
    gameLoop,
    updateTimeline,
    freezeTimeline,
    overclockTimeline,
    rollbackTimeline,
    anchorTimeline,
    openPortal,
    findGeneral,
    handlePlayerDefeat,
    updatePlayerVisibility,
    getPrunedClientState,
    paradoxHandler,
    TILE_TYPE,
    getBoardCols,
    setBoardCols,
    getBoardRows,
    setBoardRows,
    GREEK_ALPHABET
} = require('../server');

describe('Dominion Gameplay Testing Suite', () => {
    let originalCols, originalRows;

    beforeAll(() => {
        originalCols = getBoardCols();
        originalRows = getBoardRows();
    });

    afterAll(() => {
        setBoardCols(originalCols);
        setBoardRows(originalRows);
    });

    beforeEach(() => {
        // 6x6 is plenty for tests
        setBoardCols(6);
        setBoardRows(6);
        
        // Fresh game
        const game = createNewGame();
        game.players = {
            'socket-p1': { id: 1, name: 'Player 1', color: 'hsl(120, 90%, 60%)', isReady: true },
            'socket-p2': { id: 2, name: 'Player 2', color: 'hsl(240, 90%, 60%)', isReady: true }
        };
        game.playerCount = 2;
        setGame(game);
    });

    describe('1. Game Setup & Initialization', () => {
        test('calculateMapDimensions calculates board size correctly based on player count', () => {
            const dims2 = calculateMapDimensions(2);
            expect(dims2.cols).toBeGreaterThan(0);
            expect(dims2.rows).toBeGreaterThan(0);

            const dims8 = calculateMapDimensions(8);
            expect(dims8.cols * dims8.rows).toBeGreaterThan(dims2.cols * dims2.rows);
        });

        test('generateSpawnPoints creates spaced points with player IDs assigned', () => {
            const boardDimensions = { cols: 30, rows: 30 };
            const spawnPoints = generateSpawnPoints(boardDimensions, 2);
            expect(spawnPoints).toHaveLength(2);
            expect(spawnPoints[0].playerId).toBe(1);
            expect(spawnPoints[1].playerId).toBe(2);
            
            // No two spawns on the same tile
            expect(spawnPoints[0].row === spawnPoints[1].row && spawnPoints[0].col === spawnPoints[1].col).toBe(false);
        });

        test('initializeGame constructs timelines, sets lobby status, and spawns cities and generals', () => {
            const game = getGame();
            initializeGame(game);

            expect(game.gameState).toBe('RUNNING');
            expect(game.multiverse).toHaveProperty('timeline-alpha');

            const timelineAlpha = game.multiverse['timeline-alpha'];
            expect(timelineAlpha.currentState.gameStep).toBe(0);
            expect(timelineAlpha.keyframes).toHaveLength(1);

            // Both generals made it onto the board
            const p1Gen = findGeneral(1, timelineAlpha.currentState);
            const p2Gen = findGeneral(2, timelineAlpha.currentState);
            expect(p1Gen).not.toBeNull();
            expect(p2Gen).not.toBeNull();
        });
    });

    describe('2. Core Movement & Redirection/Cancellation', () => {
        let game, timeline;

        beforeEach(() => {
            game = getGame();
            
            // Hand-built board so movement is predictable
            const cols = 6;
            const rows = 6;
            setBoardCols(cols);
            setBoardRows(rows);

            const board = Array(rows).fill(null).map(() => 
                Array(cols).fill(null).map(() => ({ type: TILE_TYPE.EMPTY, ownerId: 0, army: 0 }))
            );

            // Place Generals
            board[0][0] = { type: TILE_TYPE.GENERAL, ownerId: 1, army: 100 };
            board[5][5] = { type: TILE_TYPE.GENERAL, ownerId: 2, army: 100 };

            // Place Mountain at [0][2]
            board[0][2] = { type: TILE_TYPE.MOUNTAIN, ownerId: 0, army: 0 };

            const initialGameState = { board, gameStep: 0, moves: [] };
            game.boardDimensions = { cols, rows };
            game.multiverse['timeline-alpha'] = {
                id: 'timeline-alpha',
                currentState: initialGameState,
                keyframes: [{ step: 0, gameState: JSON.parse(JSON.stringify(initialGameState)) }],
                actions: [],
                isFrozen: false,
                freezeUntilStep: 0,
                overclockUntilStep: 0,
                speedMultiplier: 1.0,
                anchorStep: 0,
                parentId: null,
                splitStep: 0,
                isUnravelling: false,
                unravelCenter: null,
                unravelRadius: 0
            };
            game.gameState = 'RUNNING';
            timeline = game.multiverse['timeline-alpha'];
        });

        test('processMove allows valid contiguous movements and updates moves queue', () => {
            const action = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 },
                    { row: 1, col: 1 }
                ],
                isSplit: false
            };

            processMove(1, action, 'timeline-alpha', game);

            expect(timeline.currentState.moves).toHaveLength(1);
            const move = timeline.currentState.moves[0];
            expect(move.ownerId).toBe(1);
            expect(move.army).toBe(99); // 100 starting - 1 left behind
            expect(timeline.currentState.board[0][0].army).toBe(1); // 1 left behind
        });

        test('processMove rejects illegal non-contiguous moves or movements through mountains', () => {
            // Through the mountain at [0][2]
            const actionThroughMountain = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 },
                    { row: 0, col: 2 }
                ],
                isSplit: false
            };

            processMove(1, actionThroughMountain, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(0);

            // Diagonal jump
            const actionDiagonalJump = {
                path: [
                    { row: 0, col: 0 },
                    { row: 1, col: 1 }
                ],
                isSplit: false
            };

            processMove(1, actionDiagonalJump, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(0);
        });

        test('processMove redirects active armies correctly and cancels the prior move, returning troops', () => {
            // First move
            const action1 = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 },
                    { row: 1, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action1, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(1);
            expect(timeline.currentState.board[0][0].army).toBe(1);

            // One step so the army's on [0][1]
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game); // MOVE_TICKS = 2, so 2 ticks per step

            const activeMove = timeline.currentState.moves[0];
            expect(activeMove.pathIndex).toBe(1); // At [0][1]
            expect(timeline.currentState.board[0][1].ownerId).toBe(1);

            // Redirect from [0][1] back to [0][0]
            const actionRedirect = {
                path: [
                    { row: 0, col: 1 },
                    { row: 0, col: 0 }
                ],
                isSplit: false
            };
            processMove(1, actionRedirect, 'timeline-alpha', game);

            // Old move's gone. [0][1] gets the 99 back + its own 1, new move leaves 1 and takes 98.
            expect(timeline.currentState.moves).toHaveLength(1);
            const redirectMove = timeline.currentState.moves[0];
            expect(redirectMove.army).toBe(98);
            expect(timeline.currentState.board[0][1].army).toBe(1);
        });

        test('processMove enforces maxMovingArmies limit and handles concurrent multi-army redirection correctly', () => {
            // Set limit to 2
            game.settings.maxMovingArmies = 2;

            // Give player 1 some armies
            timeline.currentState.board[1][0] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 50 };
            timeline.currentState.board[2][0] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 50 };
            timeline.currentState.board[3][0] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 50 };

            // Issue Move 1: from [1][0] to [1][1]
            const action1 = {
                path: [
                    { row: 1, col: 0 },
                    { row: 1, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action1, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(1);
            expect(timeline.currentState.moves[0].path[0]).toEqual({ row: 1, col: 0 });

            // Issue Move 2: from [2][0] to [2][1]
            const action2 = {
                path: [
                    { row: 2, col: 0 },
                    { row: 2, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action2, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(2);
            expect(timeline.currentState.moves[1].path[0]).toEqual({ row: 2, col: 0 });

            // Move 3: [3][0] -> [3][1], blocked (limit is 2)
            const action3 = {
                path: [
                    { row: 3, col: 0 },
                    { row: 3, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action3, 'timeline-alpha', game);
            // still 2
            expect(timeline.currentState.moves).toHaveLength(2);

            // Redirect Move 1: from [1][0] to [1][2]
            const actionRedirect = {
                path: [
                    { row: 1, col: 0 },
                    { row: 1, col: 1 },
                    { row: 1, col: 2 }
                ],
                isSplit: false
            };
            processMove(1, actionRedirect, 'timeline-alpha', game);

            // still 2
            expect(timeline.currentState.moves).toHaveLength(2);

            // Move 1 now heads to [1][2]
            const redirectedMove = timeline.currentState.moves.find(m => m.path[m.path.length - 1].row === 1 && m.path[m.path.length - 1].col === 2);
            expect(redirectedMove).toBeDefined();
            expect(redirectedMove.army).toBe(49); // 50 - 1 left behind

            // Move 2 untouched
            const intactMove = timeline.currentState.moves.find(m => m.path[0].row === 2 && m.path[0].col === 0);
            expect(intactMove).toBeDefined();
            expect(intactMove.army).toBe(49); // 50 - 1 left behind
        });

        test('processMove allows prefix and destination path extensions seamlessly without resetting movement progress', () => {
            // Player 1's board
            timeline.currentState.board[1][0] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 50 };

            // 1. Prefix extension. Move 1: [1][0] -> [1][1]
            const action1 = {
                path: [
                    { row: 1, col: 0 },
                    { row: 1, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action1, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(1);
            
            const moveObj = timeline.currentState.moves[0];
            expect(moveObj.path).toHaveLength(2);
            expect(moveObj.progress).toBe(0);

            // One tick, progress = 1
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            expect(moveObj.progress).toBe(1);

            // Extend: [1][0] -> [1][1] -> [1][2]
            const actionPrefixExtension = {
                path: [
                    { row: 1, col: 0 },
                    { row: 1, col: 1 },
                    { row: 1, col: 2 }
                ],
                isSplit: false
            };
            processMove(1, actionPrefixExtension, 'timeline-alpha', game);

            // Path updated, progress and army NOT reset
            expect(timeline.currentState.moves).toHaveLength(1);
            expect(moveObj.path).toHaveLength(3);
            expect(moveObj.progress).toBe(1); // the important bit, not reset
            expect(timeline.currentState.board[1][0].army).toBe(1); // troops not sent back

            // 2. Destination extension, from [1][2] on to [1][3]
            const actionDestExtension = {
                path: [
                    { row: 1, col: 2 },
                    { row: 1, col: 3 }
                ],
                isSplit: false
            };
            processMove(1, actionDestExtension, 'timeline-alpha', game);

            // Appended, progress still 1
            expect(timeline.currentState.moves).toHaveLength(1);
            expect(moveObj.path).toHaveLength(4);
            expect(moveObj.path[3]).toEqual({ row: 1, col: 3 });
            expect(moveObj.progress).toBe(1); // still not reset
        });

        test('soldier accumulation ticks operate normally based on step count', () => {
            // General +1 every 4 ticks, empty land +1 every 20
            timeline.currentState.board[0][1] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 10 };
            
            // Tick tick
            for (let i = 0; i < 20; i++) {
                runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            }

            // General (at 0,0) generated 5 soldiers (20 / 4)
            expect(timeline.currentState.board[0][0].army).toBe(105);

            // Empty Land (at 0,1) generated 1 soldier (20 / 20)
            expect(timeline.currentState.board[0][1].army).toBe(11);
        });
    });

    describe('3. Combat Resolution & Defeat Handlers', () => {
        let game, timeline;

        beforeEach(() => {
            game = getGame();
            const cols = 6;
            const rows = 6;
            setBoardCols(cols);
            setBoardRows(rows);

            const board = Array(rows).fill(null).map(() => 
                Array(cols).fill(null).map(() => ({ type: TILE_TYPE.EMPTY, ownerId: 0, army: 0 }))
            );

            // Player 1 General
            board[0][0] = { type: TILE_TYPE.GENERAL, ownerId: 1, army: 50 };
            // Player 2 General
            board[5][5] = { type: TILE_TYPE.GENERAL, ownerId: 2, army: 30 };
            // Neutral City
            board[0][1] = { type: TILE_TYPE.CITY, ownerId: 0, army: 10 };

            const initialGameState = { board, gameStep: 0, moves: [] };
            game.boardDimensions = { cols, rows };
            game.multiverse['timeline-alpha'] = {
                id: 'timeline-alpha',
                currentState: initialGameState,
                keyframes: [{ step: 0, gameState: JSON.parse(JSON.stringify(initialGameState)) }],
                actions: [],
                isFrozen: false,
                freezeUntilStep: 0,
                overclockUntilStep: 0,
                speedMultiplier: 1.0,
                anchorStep: 0,
                parentId: null,
                splitStep: 0,
                isUnravelling: false,
                unravelCenter: null,
                unravelRadius: 0
            };
            game.gameState = 'RUNNING';
            timeline = game.multiverse['timeline-alpha'];
        });

        test('armies can attack and conquer neutral cities if they have a larger army', () => {
            // P1 hits the city at [0][1] (10 troops)
            const action = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action, 'timeline-alpha', game);

            // Run the move (MOVE_TICKS = 2)
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);

            // P1 owns the city, 49 - 10 = 39 left.
            expect(timeline.currentState.board[0][1].ownerId).toBe(1);
            expect(timeline.currentState.board[0][1].army).toBe(39);
        });

        test('attacking enemy-occupied tiles triggers combat and correctly transfers territory', () => {
            // Setup Player 2 unit at [0][1] with 10 armies
            timeline.currentState.board[0][1] = { type: TILE_TYPE.EMPTY, ownerId: 2, army: 10 };

            // Player 1 attacks with 49 troops
            const action = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action, 'timeline-alpha', game);

            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);

            // P1 takes it, 49 - 10 = 39.
            expect(timeline.currentState.board[0][1].ownerId).toBe(1);
            expect(timeline.currentState.board[0][1].army).toBe(39);
        });

        test('attacking armies colliding head-on in transit resolves symmetrically with larger force surviving', () => {
            const timeline = game.multiverse['timeline-alpha'];

            // Setup Player 1 at [0][0] with 100 armies
            timeline.currentState.board[0][0] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 100 };
            // Setup Player 2 at [0][1] with 40 armies
            timeline.currentState.board[0][1] = { type: TILE_TYPE.EMPTY, ownerId: 2, army: 40 };

            // Player 1 orders move [0][0] -> [0][1] (sends 99 armies)
            const action1 = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action1, 'timeline-alpha', game);

            // Player 2 orders move [0][1] -> [0][0] (sends 39 armies)
            const action2 = {
                path: [
                    { row: 0, col: 1 },
                    { row: 0, col: 0 }
                ],
                isSplit: false
            };
            processMove(2, action2, 'timeline-alpha', game);

            // Run single tick logic 2 times (MOVE_TICKS = 2)
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);

            // P1 wins 99 vs 39, 60 left. Hits P2's leftover 1 on [0][1] and takes it with 59.
            expect(timeline.currentState.board[0][1].ownerId).toBe(1);
            expect(timeline.currentState.board[0][1].army).toBe(59);

            // P2's move is gone, P1 left 1 behind at [0][0].
            expect(timeline.currentState.board[0][0].ownerId).toBe(1);
            expect(timeline.currentState.board[0][0].army).toBe(1);

            // Moves array should be empty
            expect(timeline.currentState.moves).toHaveLength(0);
        });

        test('attacking armies colliding head-on in transit with equal sizes results in total wipeout', () => {
            const timeline = game.multiverse['timeline-alpha'];

            // Setup Player 1 at [0][0] with 50 armies
            timeline.currentState.board[0][0] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 50 };
            // Setup Player 2 at [0][1] with 50 armies
            timeline.currentState.board[0][1] = { type: TILE_TYPE.EMPTY, ownerId: 2, army: 50 };

            // Player 1 orders move [0][0] -> [0][1] (sends 49 armies)
            const action1 = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action1, 'timeline-alpha', game);

            // Player 2 orders move [0][1] -> [0][0] (sends 49 armies)
            const action2 = {
                path: [
                    { row: 0, col: 1 },
                    { row: 0, col: 0 }
                ],
                isSplit: false
            };
            processMove(2, action2, 'timeline-alpha', game);

            // Run single tick logic 2 times (MOVE_TICKS = 2)
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);

            // 49 vs 49, both wiped. P1 left 1 behind at [0][0].
            expect(timeline.currentState.board[0][0].ownerId).toBe(1);
            expect(timeline.currentState.board[0][0].army).toBe(1);

            // P2 left 1 at [0][1].
            expect(timeline.currentState.board[0][1].ownerId).toBe(2);
            expect(timeline.currentState.board[0][1].army).toBe(1);

            // Moves array should be empty
            expect(timeline.currentState.moves).toHaveLength(0);
        });

        test('capturing an enemy general conquers all of their territory and defeats them', () => {
            // Give Player 2 some lands
            timeline.currentState.board[0][1] = { type: TILE_TYPE.EMPTY, ownerId: 2, army: 5 };
            timeline.currentState.board[0][2] = { type: TILE_TYPE.EMPTY, ownerId: 2, army: 5 };

            // P1 general [0][0] with 50, P2 general [5][5] with 30.
            // Teleport P1's army next door and go.
            timeline.currentState.board[5][4] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 45 };

            const action = {
                path: [
                    { row: 5, col: 4 },
                    { row: 5, col: 5 }
                ],
                isSplit: false
            };
            processMove(1, action, 'timeline-alpha', game);

            // Execute attack
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);

            // P2's general falls, 44 - 30 = 14.
            expect(timeline.currentState.board[5][5].ownerId).toBe(1);
            expect(timeline.currentState.board[5][5].army).toBe(14);

            // P1 inherits all of P2's land.
            expect(timeline.currentState.board[0][1].ownerId).toBe(1);
            expect(timeline.currentState.board[0][2].ownerId).toBe(1);
        });
    });

    describe('4. Time Manipulation Powers', () => {
        let game, timeline;

        beforeEach(() => {
            game = getGame();
            const cols = 6;
            const rows = 6;
            setBoardCols(cols);
            setBoardRows(rows);

            const board = Array(rows).fill(null).map(() => 
                Array(cols).fill(null).map(() => ({ type: TILE_TYPE.EMPTY, ownerId: 0, army: 0 }))
            );

            // 1000 on P1's general so we can afford the time stuff
            board[0][0] = { type: TILE_TYPE.GENERAL, ownerId: 1, army: 1000 };
            board[5][5] = { type: TILE_TYPE.GENERAL, ownerId: 2, army: 100 };

            const initialGameState = { board, gameStep: 0, moves: [] };
            game.boardDimensions = { cols, rows };
            game.multiverse['timeline-alpha'] = {
                id: 'timeline-alpha',
                currentState: initialGameState,
                keyframes: [{ step: 0, gameState: JSON.parse(JSON.stringify(initialGameState)) }],
                actions: [],
                isFrozen: false,
                freezeUntilStep: 0,
                overclockUntilStep: 0,
                speedMultiplier: 1.0,
                anchorStep: 0,
                parentId: null,
                splitStep: 0,
                isUnravelling: false,
                unravelCenter: null,
                unravelRadius: 0
            };
            game.gameState = 'RUNNING';
            timeline = game.multiverse['timeline-alpha'];
        });

        test('splitTimeline creates a perfect timeline copy and deducts exponential HSL cost', () => {
            const initialTimelineCount = Object.keys(game.multiverse).length;
            expect(initialTimelineCount).toBe(1);

            // Perform Split
            splitTimeline(1, 'timeline-alpha', game);

            const activeTimelines = Object.keys(game.multiverse);
            expect(activeTimelines).toHaveLength(2);

            const newTimelineId = activeTimelines.find(id => id !== 'timeline-alpha');
            expect(newTimelineId).toContain('timeline-');

            // Parent/child links
            const childTimeline = game.multiverse[newTimelineId];
            expect(childTimeline.parentId).toBe('timeline-alpha');
            expect(childTimeline.splitStep).toBe(0);

            // SPLIT_BASE is 250, so 750 left in both
            expect(timeline.currentState.board[0][0].army).toBe(750);
            expect(childTimeline.currentState.board[0][0].army).toBe(750);
        });

        test('freezeTimeline pauses timeline steps and freezes movements', () => {
            // Freeze first, ~15 * 1.07^(10/5) = 17
            freezeTimeline(1, 'timeline-alpha', game, 10, 17);

            expect(timeline.isFrozen).toBe(true);
            expect(timeline.freezeUntilStep).toBe(10);
            // 1000 - 17 = 983 remaining
            expect(timeline.currentState.board[0][0].army).toBe(983);

            // Move with what's left
            const action = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action, 'timeline-alpha', game);
            expect(timeline.currentState.moves).toHaveLength(1);

            // Frozen, so the loop skips tick logic
            updateTimeline(timeline, 'timeline-alpha', game);
            expect(timeline.currentState.gameStep).toBe(1); // step goes up, nothing else
            expect(timeline.currentState.moves[0].progress).toBe(0); // didn't move
        });

        test('overclockTimeline accelerates single-tick logic executions', () => {
            // Overclock first, ~20 * 1.08^2 = 23
            overclockTimeline(1, 'timeline-alpha', game, 10, 23);

            expect(timeline.speedMultiplier).toBe(2.0);
            expect(timeline.overclockUntilStep).toBe(10);
            // 1000 - 23 = 977 remaining
            expect(timeline.currentState.board[0][0].army).toBe(977);

            // 3-long path so we can see it step
            const action = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 },
                    { row: 0, col: 2 }
                ],
                isSplit: false
            };
            processMove(1, action, 'timeline-alpha', game);

            // Overclocked, one gameLoop = two ticks
            gameLoop(game);

            // +2 steps
            expect(timeline.currentState.gameStep).toBe(2);
            // 2 ticks = one step done, pathIndex 1, progress back to 0
            expect(timeline.currentState.moves[0].pathIndex).toBe(1);
            expect(timeline.currentState.moves[0].progress).toBe(0);
        });

        test('openPortal registers portals and facilitates inter-timeline travel', () => {
            // Split so there's somewhere to go
            splitTimeline(1, 'timeline-alpha', game);
            const activeTimelines = Object.keys(game.multiverse);
            const childTimelineId = activeTimelines.find(id => id !== 'timeline-alpha');

            // Open portal at [0][1]. Cost approx 40 * 1.06^(10/5) = 44
            openPortal(1, 'timeline-alpha', { row: 0, col: 1 }, game, 10, 44);

            // Portals go both ways
            expect(game.portals).toHaveLength(2);
            
            const portalFromAlpha = game.portals.find(p => p.fromTimelineId === 'timeline-alpha');
            expect(portalFromAlpha.toTimelineId).toBe(childTimelineId);
            expect(portalFromAlpha.coords).toEqual({ row: 0, col: 1 });

            // Walk into the portal on alpha
            const action = {
                path: [
                    { row: 0, col: 0 },
                    { row: 0, col: 1 }
                ],
                isSplit: false
            };
            processMove(1, action, 'timeline-alpha', game);

            // Execute ticks
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);
            runSingleTickLogic(timeline.currentState, 'timeline-alpha', game);

            // Hopped: off alpha's moves, onto the other timeline's, popping out next to the portal.
            expect(timeline.currentState.moves).toHaveLength(0);

            const destTimeline = game.multiverse[childTimelineId];
            expect(destTimeline.currentState.moves).toHaveLength(1);

            const hoppedMove = destTimeline.currentState.moves[0];
            expect(hoppedMove.ownerId).toBe(1);
            expect(hoppedMove.causalityTag).toBeDefined();
            expect(hoppedMove.causalityTag.originTimelineId).toBe('timeline-alpha');
        });

        test('anchorTimeline updates save-point steps correctly', () => {
            // Set steps to 50, save a keyframe
            timeline.currentState.gameStep = 50;
            timeline.keyframes.push({ step: 50, gameState: JSON.parse(JSON.stringify(timeline.currentState)) });

            // Anchor the timeline
            anchorTimeline(1, 'timeline-alpha', game);

            expect(timeline.anchorStep).toBe(50);
            expect(timeline.currentState.board[0][0].army).toBe(800); // anchor costs 200
        });

        test('rollbackTimeline rewinds game states using keyframes and replaying moves', () => {
            // Keyframes at step 0 and 10
            timeline.currentState.gameStep = 10;
            timeline.keyframes.push({ step: 10, gameState: JSON.parse(JSON.stringify(timeline.currentState)) });

            // Move action at step 12
            timeline.currentState.gameStep = 15;
            timeline.currentState.board[0][1] = { type: TILE_TYPE.EMPTY, ownerId: 1, army: 50 };
            timeline.actions.push({
                step: 12,
                action: {
                    type: 'MOVE',
                    playerId: 1,
                    path: [{ row: 0, col: 1 }, { row: 1, col: 1 }],
                    isSplit: false
                }
            });

            // Revert timeline back to step 10
            rollbackTimeline(1, 'timeline-alpha', 10, game);

            // Back at 10
            expect(timeline.currentState.gameStep).toBe(10);
            // Step 12's action is gone
            expect(timeline.currentState.board[0][1].army).toBe(0);
            expect(timeline.actions).toHaveLength(0);
        });
    });

    describe('5. Paradox Handling & Causality', () => {
        let game, timeline;

        beforeEach(() => {
            game = getGame();
            const cols = 6;
            const rows = 6;
            setBoardCols(cols);
            setBoardRows(rows);

            const board = Array(rows).fill(null).map(() => 
                Array(cols).fill(null).map(() => ({ type: TILE_TYPE.EMPTY, ownerId: 0, army: 0 }))
            );

            // Player 1 General
            board[0][0] = { type: TILE_TYPE.GENERAL, ownerId: 1, army: 1000 };
            // Player 2 General
            board[5][5] = { type: TILE_TYPE.GENERAL, ownerId: 2, army: 100 };

            const initialGameState = { board, gameStep: 0, moves: [] };
            game.boardDimensions = { cols, rows };
            game.multiverse['timeline-alpha'] = {
                id: 'timeline-alpha',
                currentState: initialGameState,
                keyframes: [{ step: 0, gameState: JSON.parse(JSON.stringify(initialGameState)) }],
                actions: [],
                isFrozen: false,
                freezeUntilStep: 0,
                overclockUntilStep: 0,
                speedMultiplier: 1.0,
                anchorStep: 0,
                parentId: null,
                splitStep: 0,
                isUnravelling: false,
                unravelCenter: null,
                unravelRadius: 0
            };
            game.gameState = 'RUNNING';
            timeline = game.multiverse['timeline-alpha'];
        });

        test('unravelling timeline: child timeline unravels if parent is rolled back past split step', () => {
            // Parent at 20, split off a child
            timeline.currentState.gameStep = 20;
            timeline.keyframes.push({ step: 20, gameState: JSON.parse(JSON.stringify(timeline.currentState)) });

            splitTimeline(1, 'timeline-alpha', game);
            const activeTimelines = Object.keys(game.multiverse);
            const childTimelineId = activeTimelines.find(id => id !== 'timeline-alpha');
            const childTimeline = game.multiverse[childTimelineId];

            expect(childTimeline.splitStep).toBe(20);

            // Roll parent back to 10, before the split
            rollbackTimeline(1, 'timeline-alpha', 0, game);

            // Paradox handler should notice
            paradoxHandler(game);

            // Child's unravelling
            expect(childTimeline.isUnravelling).toBe(true);
            expect(childTimeline.unravelCenter).toBeDefined();

            // Again, so it eats some tiles
            paradoxHandler(game);
            expect(childTimeline.unravelRadius).toBe(1);
            
            // Unravel starts at the general (0,0), so that's gone
            expect(childTimeline.currentState.board[0][0].type).toBe(TILE_TYPE.ERASED);
            expect(childTimeline.currentState.board[0][0].army).toBe(0);
        });

        test('timeline erasure reparents child timelines to grandparent to preserve UI connectivity', () => {
            // 1. Set timeline-alpha step to 10 and split to create timeline-beta
            timeline.currentState.gameStep = 10;
            timeline.keyframes.push({ step: 10, gameState: JSON.parse(JSON.stringify(timeline.currentState)) });
            splitTimeline(1, 'timeline-alpha', game);

            const betaId = Object.keys(game.multiverse).find(id => id !== 'timeline-alpha');
            const betaTimeline = game.multiverse[betaId];
            expect(betaTimeline.parentId).toBe('timeline-alpha');

            // 2. Set timeline-beta step to 20 and split to create timeline-gamma
            betaTimeline.currentState.gameStep = 20;
            betaTimeline.keyframes.push({ step: 20, gameState: JSON.parse(JSON.stringify(betaTimeline.currentState)) });
            splitTimeline(1, betaId, game);

            const gammaId = Object.keys(game.multiverse).find(id => id !== 'timeline-alpha' && id !== betaId);
            const gammaTimeline = game.multiverse[gammaId];
            expect(gammaTimeline.parentId).toBe(betaId);

            // 3. Rollback timeline-alpha past timeline-beta's splitStep (10)
            rollbackTimeline(1, 'timeline-alpha', 0, game);

            // 4. beta starts unravelling
            paradoxHandler(game);
            expect(betaTimeline.isUnravelling).toBe(true);

            // 5. Keep going till beta's gone
            for (let i = 0; i < 15; i++) {
                paradoxHandler(game);
            }

            // 6. beta's deleted
            expect(game.multiverse[betaId]).toBeUndefined();

            // 7. gamma got reparented to alpha
            expect(gammaTimeline.parentId).toBe('timeline-alpha');
        });

        test('causality violation: units and territory erased if hopped-from portal history is undone', () => {
            // Split to make beta
            splitTimeline(1, 'timeline-alpha', game);
            const activeTimelines = Object.keys(game.multiverse);
            const childTimelineId = activeTimelines.find(id => id !== 'timeline-alpha');
            const childTimeline = game.multiverse[childTimelineId];

            // Parent keyframe at 10, then on to 20
            timeline.currentState.gameStep = 10;
            timeline.keyframes.push({ step: 10, gameState: JSON.parse(JSON.stringify(timeline.currentState)) });
            timeline.currentState.gameStep = 20;

            // Hopped unit in the child, causality says alpha step 15
            childTimeline.currentState.board[3][3] = {
                type: TILE_TYPE.EMPTY,
                ownerId: 1,
                army: 40,
                causalityTag: { originTimelineId: 'timeline-alpha', originStep: 15 }
            };

            // No paradox yet, alpha's at 20 (>= 15)
            paradoxHandler(game);
            expect(childTimeline.currentState.board[3][3].army).toBe(40);

            // Roll alpha back to 10, step 15 never happened
            rollbackTimeline(1, 'timeline-alpha', 10, game);

            // Paradox handler
            paradoxHandler(game);

            // Unit's gone, tile neutral
            const neutralizedTile = childTimeline.currentState.board[3][3];
            expect(neutralizedTile.army).toBe(0);
            expect(neutralizedTile.ownerId).toBe(0);
            expect(neutralizedTile.causalityTag).toBeUndefined();
            expect(game.paradoxEvents).toHaveLength(1);
        });
    });
});
