import React, { useState, useEffect } from 'react';
import {
  AppBar,
  Box,
  CssBaseline,
  Divider,
  Drawer,
  IconButton,
  List,
  ListItemButton,
  ListItemText,
  Toolbar,
  Typography,
  useMediaQuery,
  createTheme,
  ThemeProvider,
  CircularProgress
} from '@mui/material';
import MenuIcon from '@mui/icons-material/Menu';
import { styled } from '@mui/system';

import logo from './assets/bracto-logo.png';

// Define the Song type for type safety
interface Song {
  id: number;
  title: string;
  lyrics: string;
}

const drawerWidth = 240;

const theme = createTheme({
  palette: {
    primary: {
      main: '#607d8b',
    },
    secondary: {
      main: '#e5e5e5',
    },
    background: {
      default: '#f5f5f5',
    },
  },
  typography: {
    fontFamily: 'Inter, sans-serif',
  },
});

const MainContent = styled(Box)({
  flexGrow: 1,
  padding: theme.spacing(3),
  height: '100vh',
  overflowY: 'auto',
});

const TitleTypography = styled(Typography)({
  fontSize: '2rem',
  fontWeight: 'bold',
  marginBottom: theme.spacing(2),
  color: theme.palette.primary.main,
});

const LyricsPre = styled('pre')({
  whiteSpace: 'pre-wrap',
  wordWrap: 'break-word',
  fontSize: '1rem',
  lineHeight: 1.6,
  backgroundColor: theme.palette.secondary.main,
  padding: theme.spacing(2),
  borderRadius: theme.shape.borderRadius,
  border: `1px solid ${theme.palette.secondary.light}`,
});

const url= 'https://gist.githubusercontent.com/mkitowski/5284abe7348f5b8fabb513f6a982f21c/raw/e2f5f2434992177f1debc4336c4914911ad07c69/songs.json';

export default function App() {
  const [songs, setSongs] = useState<Song[]>([]);
  const [selectedSong, setSelectedSong] = useState<Song | null>(null);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const isDesktop = useMediaQuery(theme.breakpoints.up('md'));

  useEffect(() => {
    const fetchSongs = async () => {
      try {
        const response = await fetch(url);
        if (!response.ok) {
          throw new Error('Failed to fetch songs from local JSON file.');
        }
        const data: Song[] = await response.json();
        const sortedData = data.sort((a, b) => a.title.localeCompare(b.title));
        setSongs(sortedData);
        if (sortedData.length > 0) {
          setSelectedSong(sortedData[0]); // Select the first song by default
        }
      } catch (error) {
        console.error("Error fetching songs:", error);
      } finally {
        setIsLoading(false);
      }
    };
    fetchSongs();
  }, []);

  const handleDrawerToggle = () => {
    setMobileOpen(!mobileOpen);
  };

  const handleSongClick = (song: Song) => {
    setSelectedSong(song);
    if (!isDesktop) {
      setMobileOpen(false);
    }
  };

  const drawer = (
    <div>
      <Toolbar />
      <Divider />
      <List>
        {songs.map((song) => (
          <ListItemButton
            key={song.id}
            onClick={() => handleSongClick(song)}
            selected={selectedSong?.id === song.id}
          >
            <ListItemText primary={song.title} />
          </ListItemButton>
        ))}
      </List>
    </div>
  );

  return (
    <ThemeProvider theme={theme}>
      <Box sx={{ display: 'flex' }}>
        <CssBaseline />
        <AppBar
          position="fixed"
          sx={{
            width: { md: `calc(100% - ${drawerWidth}px)` },
            ml: { md: `${drawerWidth}px` },
          }}
          
        >
          <Toolbar>
            <IconButton
              color="inherit"
              aria-label="open drawer"
              edge="start"
              onClick={handleDrawerToggle}
              sx={{ mr: 2, display: { md: 'none' } }}
            >
              <MenuIcon />
            </IconButton>
              <img src={logo} alt="Śpiewnik Św Pawła" height={35}/>
           
          </Toolbar>
        </AppBar>
        <Box
          component="nav"
          sx={{ width: { md: drawerWidth }, flexShrink: { md: 0 } }}
          aria-label="mailbox folders"
        >
          {/* Mobile Drawer */}
          <Drawer
            variant="temporary"
            open={mobileOpen}
            onClose={handleDrawerToggle}
            ModalProps={{
              keepMounted: true, // Better open performance on mobile.
            }}
            sx={{
              display: { xs: 'block', md: 'none' },
              '& .MuiDrawer-paper': {
                boxSizing: 'border-box',
                width: drawerWidth,
              },
            }}
          >
            {drawer}
          </Drawer>
          {/* Desktop Drawer */}
          <Drawer
            variant="permanent"
            sx={{
              display: { xs: 'none', md: 'block' },
              '& .MuiDrawer-paper': {
                boxSizing: 'border-box',
                width: drawerWidth,
              },
            }}
            open
          >
            {drawer}
          </Drawer>
        </Box>
        <MainContent component="main">
          <Toolbar />
          {isLoading ? (
            <Box sx={{ display: 'flex', justifyContent: 'center', alignItems: 'center', height: '80vh' }}>
              <CircularProgress />
            </Box>
          ) : selectedSong ? (
            <Box>
              <TitleTypography variant="h4">{selectedSong.title}</TitleTypography>
              <LyricsPre>{selectedSong.lyrics}</LyricsPre>
            </Box>
          ) : (
            <Typography variant="body1">
              Wybierz piosenkę z menu, aby zobaczyć jej tekst.
            </Typography>
          )}
        </MainContent>
      </Box>
    </ThemeProvider>
  );
}
